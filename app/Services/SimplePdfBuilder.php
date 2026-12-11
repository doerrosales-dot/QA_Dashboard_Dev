<?php

namespace App\Services;

class SimplePdfBuilder
{
    /**
     * Build a multi-page PlumbersStock QA PDF report from structured lines.
     *
     * Supported line prefixes:
     * - `## `  Section heading (12pt bold)
     * - `### ` Subheading / finding heading (10pt bold)
     * - `KV:`  Key-value table row (`KV:Field|Value`)
     * - `TR:`  3-column table row (`TR:Col1|Col2|Col3`)
     * - `TH:`  3-column table header (`TH:Col1|Col2|Col3`)
     * - `---`  Horizontal rule
     *
     * @param  list<string>  $lines
     */
    public function build(
        string $title,
        string $subtitle,
        array $lines,
        string $eyebrow = 'PLUMBERSSTOCK · EMPLOYEE GUIDE',
    ): string {
        $wrapped = [];
        $wrapped[] = ['type' => 'text', 'font' => 'F2', 'size' => 8, 'text' => $eyebrow];
        $wrapped[] = ['type' => 'text', 'font' => 'F2', 'size' => 16, 'text' => $title];
        $wrapped[] = ['type' => 'text', 'font' => 'F1', 'size' => 10, 'text' => $subtitle];
        $wrapped[] = ['type' => 'rule', 'font' => 'F1', 'size' => 9, 'text' => str_repeat('-', 96)];

        foreach ($lines as $line) {
            if ($line === '') {
                $wrapped[] = ['type' => 'blank', 'font' => 'F1', 'size' => 9, 'text' => ''];

                continue;
            }

            if ($line === '---') {
                $wrapped[] = ['type' => 'rule', 'font' => 'F1', 'size' => 9, 'text' => str_repeat('-', 96)];

                continue;
            }

            if (str_starts_with($line, 'KV:')) {
                $parts = explode('|', substr($line, 3), 2);
                $key = trim($parts[0] ?? '');
                $val = trim($parts[1] ?? '');
                $valLines = explode("\n", wordwrap($val, 62, "\n", true));

                foreach ($valLines as $idx => $vLine) {
                    $wrapped[] = [
                        'type' => 'kv',
                        'font' => 'F1',
                        'size' => 9,
                        'col1' => $idx === 0 ? $key : '',
                        'col2' => $vLine,
                    ];
                }

                continue;
            }

            if (str_starts_with($line, 'TH:') || str_starts_with($line, 'TR:')) {
                $isHeader = str_starts_with($line, 'TH:');
                $parts = explode('|', substr($line, 3), 3);
                $c1 = trim($parts[0] ?? '');
                $c2 = trim($parts[1] ?? '');
                $c3 = trim($parts[2] ?? '');
                $c3Lines = explode("\n", wordwrap($c3, 56, "\n", true));

                foreach ($c3Lines as $idx => $descLine) {
                    $wrapped[] = [
                        'type' => 'tr',
                        'font' => $isHeader ? 'F2' : 'F1',
                        'size' => 9,
                        'col1' => $idx === 0 ? $c1 : '',
                        'col2' => $idx === 0 ? $c2 : '',
                        'col3' => $descLine,
                    ];
                }

                continue;
            }

            $isH2 = str_starts_with($line, '## ');
            $isH3 = str_starts_with($line, '### ');
            $font = ($isH2 || $isH3) ? 'F2' : 'F1';
            $size = $isH2 ? 12 : ($isH3 ? 10 : 9);
            $clean = $isH2 ? substr($line, 3) : ($isH3 ? substr($line, 4) : $line);
            $width = $isH2 ? 74 : ($isH3 ? 84 : 94);

            foreach (explode("\n", wordwrap($clean, $width, "\n", true)) as $part) {
                $wrapped[] = ['type' => 'text', 'font' => $font, 'size' => $size, 'text' => $part];
            }
        }

        $pages = array_chunk($wrapped, 48);

        if ($pages === []) {
            $pages = [[]];
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';

        $pageIds = [];
        $nextId = 5;
        $totalPages = count($pages);

        foreach ($pages as $pageIndex => $pageLines) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $pageIds[] = $pageId;

            $stream = "BT\n";
            $y = 755;

            foreach ($pageLines as $item) {
                $type = $item['type'];

                if ($type === 'blank') {
                    $y -= 8;

                    continue;
                }

                if ($type === 'kv') {
                    if ($item['col1'] !== '') {
                        $stream .= sprintf("/F2 9 Tf 1 0 0 1 48 %d Tm (%s) Tj\n", $y, $this->escape($item['col1']));
                    }
                    $stream .= sprintf("/F1 9 Tf 1 0 0 1 195 %d Tm (%s) Tj\n", $y, $this->escape($item['col2']));
                    $y -= 13;

                    continue;
                }

                if ($type === 'tr') {
                    $font = $item['font'];
                    if ($item['col1'] !== '') {
                        $stream .= sprintf("/%s 9 Tf 1 0 0 1 48 %d Tm (%s) Tj\n", $font, $y, $this->escape($item['col1']));
                    }
                    if ($item['col2'] !== '') {
                        $stream .= sprintf("/%s 9 Tf 1 0 0 1 155 %d Tm (%s) Tj\n", $font, $y, $this->escape($item['col2']));
                    }
                    $stream .= sprintf("/%s 9 Tf 1 0 0 1 235 %d Tm (%s) Tj\n", $font, $y, $this->escape($item['col3']));
                    $y -= 13;

                    continue;
                }

                $text = $this->escape($item['text']);
                $font = $item['font'];
                $size = $item['size'];
                $stream .= sprintf("/%s %d Tf 1 0 0 1 48 %d Tm (%s) Tj\n", $font, $size, $y, $text);
                $y -= ($size >= 14 ? 20 : ($size >= 12 ? 16 : 13));
            }

            $footerLeft = $this->escape($title);
            $footerRight = $this->escape(sprintf('Page %d of %d', $pageIndex + 1, $totalPages));
            $stream .= sprintf("/F1 8 Tf 1 0 0 1 48 28 Tm (%s) Tj\n", $footerLeft);
            $stream .= sprintf("/F1 8 Tf 1 0 0 1 515 28 Tm (%s) Tj\nET\n", $footerRight);

            $objects[$contentId] = sprintf("<< /Length %d >>\nstream\n%sendstream", strlen($stream), $stream);
            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                $contentId
            );
        }

        $kids = implode(' ', array_map(fn (int $id): string => $id.' 0 R', $pageIds));
        $objects[2] = sprintf('<< /Type /Pages /Kids [%s] /Count %d >>', $kids, count($pageIds));

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$body."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= sprintf("xref\n0 %d\n0000000000 65535 f \n", $count);

        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= sprintf("trailer\n<< /Size %d /Root 1 0 R >>\nstartxref\n%d\n%%%%EOF\n", $count, $xrefOffset);

        return $pdf;
    }

    private function escape(string $text): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
    }
}
