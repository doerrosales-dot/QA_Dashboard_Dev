<?php

declare(strict_types=1);

/**
 * Lightweight Markdown → HTML for Chrome --print-to-pdf.
 * Usage: php md_to_pdf.php input.md output.html "Title"
 */

if ($argc < 4) {
    fwrite(STDERR, "Usage: php md_to_pdf.php input.md output.html \"Title\"\n");
    exit(1);
}

[$script, $mdPath, $htmlPath, $title] = $argv;
$raw = file_get_contents($mdPath);
if ($raw === false) {
    fwrite(STDERR, "Cannot read {$mdPath}\n");
    exit(1);
}

$projectRoot = realpath(dirname($mdPath)) ?: dirname($mdPath);
$lines = preg_split("/\r\n|\n|\r/", $raw) ?: [];
$body = [];
$inCode = false;
$inTable = false;
$para = [];

$flushPara = function () use (&$para, &$body): void {
    if ($para === []) {
        return;
    }
    $text = inline(implode(' ', $para));
    $body[] = '<p>'.$text.'</p>';
    $para = [];
};

$closeTable = function () use (&$inTable, &$body): void {
    if ($inTable) {
        $body[] = '</table>';
        $inTable = false;
    }
};

foreach ($lines as $line) {
    if (str_starts_with(trim($line), '```')) {
        $flushPara();
        $closeTable();
        if ($inCode) {
            $body[] = '</pre>';
            $inCode = false;
        } else {
            $body[] = '<pre>';
            $inCode = true;
        }

        continue;
    }

    if ($inCode) {
        $body[] = htmlspecialchars($line, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        continue;
    }

    if (str_starts_with(ltrim($line), '|')) {
        $flushPara();
        $cells = array_map('trim', explode('|', trim($line, " \t|")));
        if ($cells !== [] && preg_match('/^[\s:-]+$/', implode('', $cells))) {
            continue;
        }
        if (! $inTable) {
            $body[] = '<table>';
            $inTable = true;
            $tag = 'th';
        } else {
            $tag = 'td';
        }
        $row = '';
        foreach ($cells as $cell) {
            $row .= '<'.$tag.'>'.inline(htmlspecialchars($cell, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')).'</'.$tag.'>';
        }
        $body[] = '<tr>'.$row.'</tr>';

        continue;
    }

    $closeTable();

    if (trim($line) === '---') {
        $flushPara();
        $body[] = '<hr>';

        continue;
    }

    if (preg_match('/^### (.+)$/', $line, $m)) {
        $flushPara();
        $body[] = '<h3>'.inline(htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')).'</h3>';

        continue;
    }
    if (preg_match('/^## (.+)$/', $line, $m)) {
        $flushPara();
        $body[] = '<h2>'.inline(htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')).'</h2>';

        continue;
    }
    if (preg_match('/^# (.+)$/', $line, $m)) {
        $flushPara();
        $body[] = '<h1>'.inline(htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')).'</h1>';

        continue;
    }
    if (preg_match('/^[-*] (.+)$/', $line, $m)) {
        $flushPara();
        $body[] = '<ul><li>'.inline(htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')).'</li></ul>';

        continue;
    }
    if (preg_match('/^\d+\. (.+)$/', $line, $m)) {
        $flushPara();
        $body[] = '<ol><li>'.inline(htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')).'</li></ol>';

        continue;
    }
    if (preg_match('/^!\[(.*?)\]\((.+?)\)$/', trim($line), $m)) {
        $flushPara();
        $closeTable();
        $alt = htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $src = $m[2];
        $resolved = null;
        if (! preg_match('#^(https?:)?//#i', $src) && ! str_starts_with($src, 'file:') && ! str_starts_with($src, 'data:')) {
            $candidate = $projectRoot.DIRECTORY_SEPARATOR.str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $src);
            $resolved = realpath($candidate) ?: null;
        }

        // Chrome --print-to-pdf often blocks local <img src="file://...">; inline SVGs and data-URI rasters.
        if ($resolved !== null && str_ends_with(strtolower($resolved), '.svg')) {
            $svg = file_get_contents($resolved);
            if ($svg !== false) {
                $svg = preg_replace('/<\?xml.*?\?>/i', '', $svg) ?? $svg;
                $body[] = '<figure class="diagram" role="img" aria-label="'.$alt.'">'.$svg.'<figcaption>'.$alt.'</figcaption></figure>';

                continue;
            }
        }

        if ($resolved !== null && preg_match('/\.(png|jpe?g|webp|gif)$/i', $resolved)) {
            $bytes = file_get_contents($resolved);
            if ($bytes !== false) {
                $mime = match (strtolower(pathinfo($resolved, PATHINFO_EXTENSION))) {
                    'jpg', 'jpeg' => 'image/jpeg',
                    'webp' => 'image/webp',
                    'gif' => 'image/gif',
                    default => 'image/png',
                };
                $dataUri = 'data:'.$mime.';base64,'.base64_encode($bytes);
                $body[] = '<figure class="diagram"><img src="'.$dataUri.'" alt="'.$alt.'"><figcaption>'.$alt.'</figcaption></figure>';

                continue;
            }
        }

        $href = htmlspecialchars($src, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $body[] = '<figure class="diagram"><p><em>Missing diagram:</em> '.$alt.' (<code>'.$href.'</code>)</p></figure>';

        continue;
    }
    if (trim($line) === '') {
        $flushPara();

        continue;
    }

    $para[] = htmlspecialchars($line, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$flushPara();
$closeTable();
if ($inCode) {
    $body[] = '</pre>';
}

$html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{$title}</title>
<style>
  @page { size: Letter; margin: 0.55in; }
  body { font-family: Georgia, "Times New Roman", serif; color: #221e1a; font-size: 10.5pt; line-height: 1.45; }
  h1 { font-size: 20pt; margin: 0 0 10px; }
  h2 { font-size: 13.5pt; margin: 20px 0 8px; border-bottom: 1px solid #ddd4c6; padding-bottom: 4px; }
  h3 { font-size: 11.5pt; margin: 14px 0 6px; }
  p, li { margin: 0 0 6px; }
  ul, ol { margin: 0 0 10px 1.2em; padding: 0; }
  table { width: 100%; border-collapse: collapse; margin: 8px 0 14px; font-size: 9.5pt; }
  th, td { border: 1px solid #ddd4c6; padding: 5px 7px; text-align: left; vertical-align: top; }
  th { background: #f3eee6; }
  code, pre { font-family: Consolas, "Courier New", monospace; font-size: 8.5pt; }
  pre { background: #f6f1e8; border: 1px solid #ddd4c6; padding: 8px; white-space: pre-wrap; }
  hr { border: 0; border-top: 1px solid #ddd4c6; margin: 16px 0; }
  a { color: #9a3412; }
  figure.diagram { margin: 12px 0 18px; page-break-inside: avoid; border: 1px solid #ddd4c6; background: #fff; padding: 8px; }
  figure.diagram img, figure.diagram > svg { width: 100%; height: auto; display: block; }
  figure.diagram figcaption { font-size: 9pt; color: #6b6358; margin-top: 6px; font-style: italic; }
</style>
</head>
<body>
HTML;

$html .= implode("\n", $body)."\n</body>\n</html>\n";
file_put_contents($htmlPath, $html);
echo "Wrote {$htmlPath}\n";

function inline(string $text): string
{
    $text = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text) ?? $text;
    $text = preg_replace('/`([^`]+)`/', '<code>$1</code>', $text) ?? $text;
    $text = preg_replace('/\[(.+?)\]\((.+?)\)/', '<a href="$2">$1</a>', $text) ?? $text;

    return $text;
}
