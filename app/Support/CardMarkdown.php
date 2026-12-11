<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Str;

class CardMarkdown
{
    /**
     * Tags CommonMark may emit that are safe to keep after attributes are stripped.
     *
     * @var list<string>
     */
    private const ALLOWED = [
        'a', 'p', 'br', 'ul', 'ol', 'li', 'strong', 'em', 'code', 'pre',
        'blockquote', 'h1', 'h2', 'h3', 'h4', 'hr', 'img', 'del', 'table',
        'thead', 'tbody', 'tr', 'th', 'td', 'input',
    ];

    /**
     * @var list<string>
     */
    private const REMOVED = [
        'script', 'style', 'iframe', 'object', 'embed', 'form', 'link', 'meta', 'svg', 'math',
    ];

    public static function toHtml(string $markdown): string
    {
        $html = Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);

        return self::sanitize($html);
    }

    public static function excerpt(string $markdown, int $limit = 180): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags(self::toHtml($markdown))) ?? '');

        return Str::limit($text, $limit, '…');
    }

    private static function sanitize(string $html): string
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);

        $document->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="card-markdown">'.$html.'</div></body></html>'
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = (new DOMXPath($document))->query('//*[@id="card-markdown"]')->item(0);

        if (! $root instanceof DOMElement) {
            return '';
        }

        self::walk($root);

        $rendered = '';

        foreach ($root->childNodes as $child) {
            $rendered .= $document->saveHTML($child);
        }

        return $rendered;
    }

    private static function walk(DOMNode $node): void
    {
        $children = [];

        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::REMOVED, true)) {
                $child->parentNode?->removeChild($child);

                continue;
            }

            self::walk($child);

            if (! in_array($tag, self::ALLOWED, true)) {
                self::unwrap($child);

                continue;
            }

            self::cleanAttributes($child, $tag);
        }
    }

    private static function unwrap(DOMElement $element): void
    {
        $parent = $element->parentNode;

        if ($parent === null) {
            return;
        }

        while ($element->firstChild !== null) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }

    private static function cleanAttributes(DOMElement $element, string $tag): void
    {
        $href = $element->getAttribute('href');
        $src = $element->getAttribute('src');
        $alt = $element->getAttribute('alt');
        $type = strtolower($element->getAttribute('type'));
        $checked = $element->hasAttribute('checked');

        while ($element->attributes?->length > 0) {
            $attribute = $element->attributes->item(0);

            if ($attribute === null) {
                break;
            }

            $element->removeAttributeNode($attribute);
        }

        if ($tag === 'a') {
            $safe = SafeUrl::http($href);

            if ($safe !== null) {
                $element->setAttribute('href', $safe);
                $element->setAttribute('rel', 'noopener noreferrer');
                $element->setAttribute('target', '_blank');
            }
        }

        if ($tag === 'img') {
            $safe = SafeUrl::https($src);

            if ($safe === null) {
                self::unwrap($element);

                return;
            }

            $element->setAttribute('src', $safe);
            $element->setAttribute('alt', $alt);
        }

        if ($tag === 'input') {
            if ($type !== 'checkbox') {
                $element->parentNode?->removeChild($element);

                return;
            }

            $element->setAttribute('type', 'checkbox');
            $element->setAttribute('disabled', 'disabled');

            if ($checked) {
                $element->setAttribute('checked', 'checked');
            }
        }
    }
}
