<?php

namespace App\Services;

use DOMDocument;
use Illuminate\Http\UploadedFile;
use ZipArchive;

class DocumentTextExtractor
{
    private const TEXT_EXTENSIONS = ['txt', 'md', 'csv', 'json', 'log'];

    public function extract(UploadedFile $file, string $extension): ?string
    {
        $ext = strtolower($extension);

        if (in_array($ext, self::TEXT_EXTENSIONS, true)) {
            $contents = file_get_contents($file->getRealPath());

            if ($contents === false) {
                return null;
            }

            return $this->normalizeText($contents);
        }

        if ($ext === 'docx') {
            return $this->extractDocx($file->getRealPath());
        }

        if ($ext === 'odt') {
            return $this->extractOdt($file->getRealPath());
        }

        return null;
    }

    private function extractDocx(string $path): ?string
    {
        if (! class_exists(ZipArchive::class)) {
            return null;
        }

        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            return null;
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if (! is_string($xml) || $xml === '') {
            return null;
        }

        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            return null;
        }

        $paragraphs = [];

        foreach ($dom->getElementsByTagName('p') as $paragraph) {
            $text = trim($paragraph->textContent);

            if ($text !== '') {
                $paragraphs[] = $text;
            }
        }

        if ($paragraphs === []) {
            return null;
        }

        return $this->normalizeText(implode("\n\n", $paragraphs));
    }

    private function extractOdt(string $path): ?string
    {
        if (! class_exists(ZipArchive::class)) {
            return null;
        }

        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            return null;
        }

        $xml = $zip->getFromName('content.xml');
        $zip->close();

        if (! is_string($xml) || $xml === '') {
            return null;
        }

        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            return null;
        }

        $paragraphs = [];

        foreach ($dom->getElementsByTagName('p') as $paragraph) {
            $text = trim($paragraph->textContent);

            if ($text !== '') {
                $paragraphs[] = $text;
            }
        }

        if ($paragraphs === []) {
            return null;
        }

        return $this->normalizeText(implode("\n\n", $paragraphs));
    }

    private function normalizeText(string $raw): string
    {
        $utf8 = mb_convert_encoding($raw, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
        $clean = str_replace(["\r\n", "\r"], "\n", $utf8);

        return trim($clean);
    }
}
