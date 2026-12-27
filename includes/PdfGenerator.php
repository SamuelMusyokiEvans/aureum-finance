<?php
declare(strict_types=1);

/**
 * Self-contained PDF 1.4 report generator for Aureum Finance (KES).
 * Automatically delegates to Dompdf if installed via Composer (vendor/autoload.php),
 * otherwise renders a clean, formatted multi-page PDF natively in pure PHP.
 */
class PdfGenerator
{
    public static function outputReport(
        string $filename,
        string $title,
        string $subtitle,
        array $summaryRows,
        array $headers,
        array $rows,
        string $orgName = 'Savanna Ventures Ltd'
    ): never {
        if (file_exists(BASE_PATH . '/vendor/autoload.php')) {
            require_once BASE_PATH . '/vendor/autoload.php';
            if (class_exists(\Dompdf\Dompdf::class)) {
                self::outputWithDompdf($filename, $title, $subtitle, $summaryRows, $headers, $rows, $orgName);
            }
        }
        self::outputNativePdf($filename, $title, $subtitle, $summaryRows, $headers, $rows, $orgName);
    }

    private static function outputWithDompdf(
        string $filename,
        string $title,
        string $subtitle,
        array $summaryRows,
        array $headers,
        array $rows,
        string $orgName
    ): never {
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>
            body { font-family: DejaVu Sans, sans-serif; color: #252525; font-size: 11px; margin: 24px; }
            .hdr { border-bottom: 3px solid #F4C430; padding-bottom: 10px; margin-bottom: 16px; }
            .brand { font-size: 18px; font-weight: bold; color: #252525; }
            .sub { color: #5D5F5B; font-size: 10px; margin-top: 2px; }
            .kpi-grid { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
            .kpi-grid td { background: #FAFAF5; border: 1px solid #E2E3DE; padding: 8px 10px; }
            table.data { width: 100%; border-collapse: collapse; }
            table.data th { background: #F1F1ED; text-align: left; padding: 7px 8px; border-bottom: 1px solid #C6C7C2; font-size: 10px; }
            table.data td { padding: 6px 8px; border-bottom: 1px solid #E2E3DE; font-size: 10px; }
            .num { text-align: right; }
        </style></head><body>';
        $html .= '<div class="hdr"><div class="brand">' . htmlspecialchars($orgName) . ' — ' . htmlspecialchars($title) . '</div>';
        $html .= '<div class="sub">' . htmlspecialchars($subtitle) . ' | Generated ' . date('d M Y H:i') . '</div></div>';
        if ($summaryRows) {
            $html .= '<table class="kpi-grid"><tr>';
            foreach ($summaryRows as $k => $v) {
                $html .= '<td><strong>' . htmlspecialchars((string) $k) . '</strong><br>' . htmlspecialchars((string) $v) . '</td>';
            }
            $html .= '</tr></table>';
        }
        $html .= '<table class="data"><thead><tr>';
        foreach ($headers as $h) {
            $html .= '<th>' . htmlspecialchars((string) $h) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($rows as $r) {
            $html .= '<tr>';
            foreach ($r as $cell) {
                $html .= '<td>' . htmlspecialchars((string) $cell) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table></body></html>';

        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        $dompdf->stream($filename, ['Attachment' => true]);
        exit;
    }

    private static function outputNativePdf(
        string $filename,
        string $title,
        string $subtitle,
        array $summaryRows,
        array $headers,
        array $rows,
        string $orgName
    ): never {
        // A4 Portrait: 595 x 842 pt
        $pageW = 595;
        $pageH = 842;
        $margin = 36;
        $usableW = $pageW - ($margin * 2);

        $pages = [];
        $currentStream = '';
        $y = $pageH - 46;

        $startPage = function (bool $firstPage) use (&$currentStream, &$y, $pageW, $pageH, $margin, $usableW, $orgName, $title, $subtitle, $summaryRows): void {
            $currentStream = '';
            // Top golden accent bar (#F4C430)
            $currentStream .= "0.957 0.769 0.188 rg\n{$margin} " . ($pageH - 28) . " {$usableW} 4 re f\n";
            // Title
            $currentStream .= "0.145 0.145 0.145 rg\nBT /F2 14 Tf {$margin} " . ($pageH - 48) . " Td (" . self::pdfEsc($orgName . ' - ' . $title) . ") Tj ET\n";
            $currentStream .= "0.365 0.373 0.357 rg\nBT /F1 9 Tf {$margin} " . ($pageH - 62) . " Td (" . self::pdfEsc($subtitle . ' | Generated: ' . date('d M Y H:i')) . ") Tj ET\n";
            $y = $pageH - 84;

            if ($firstPage && !empty($summaryRows)) {
                $boxW = $usableW / max(1, count($summaryRows));
                $i = 0;
                foreach ($summaryRows as $label => $val) {
                    $bx = $margin + ($i * $boxW);
                    $currentStream .= "0.980 0.980 0.961 rg\n{$bx} " . ($y - 34) . " " . ($boxW - 6) . " 34 re f\n";
                    $currentStream .= "0.886 0.890 0.871 RG\n0.5 w\n{$bx} " . ($y - 34) . " " . ($boxW - 6) . " 34 re S\n";
                    $currentStream .= "0.365 0.373 0.357 rg\nBT /F1 7.5 Tf " . ($bx + 6) . " " . ($y - 12) . " Td (" . self::pdfEsc((string) $label) . ") Tj ET\n";
                    $currentStream .= "0.145 0.145 0.145 rg\nBT /F2 9.5 Tf " . ($bx + 6) . " " . ($y - 26) . " Td (" . self::pdfEsc((string) $val) . ") Tj ET\n";
                    $i++;
                }
                $y -= 50;
            }
        };

        $drawTableHeader = function () use (&$currentStream, &$y, $margin, $usableW, $headers): void {
            $colCount = max(1, count($headers));
            $colW = $usableW / $colCount;
            $currentStream .= "0.945 0.945 0.929 rg\n{$margin} " . ($y - 18) . " {$usableW} 18 re f\n";
            $currentStream .= "0.145 0.145 0.145 rg\n";
            foreach ($headers as $idx => $h) {
                $x = $margin + ($idx * $colW) + 4;
                $currentStream .= "BT /F2 8 Tf {$x} " . ($y - 12) . " Td (" . self::pdfEsc(self::truncate((string) $h, (int) ($colW / 4.8))) . ") Tj ET\n";
            }
            $y -= 20;
        };

        $startPage(true);
        $drawTableHeader();

        $colCount = max(1, count($headers));
        $colW = $usableW / $colCount;

        foreach ($rows as $rowIdx => $row) {
            if ($y < 54) {
                $pages[] = $currentStream;
                $startPage(false);
                $drawTableHeader();
            }
            if ($rowIdx % 2 === 1) {
                $currentStream .= "0.985 0.985 0.975 rg\n{$margin} " . ($y - 16) . " {$usableW} 16 re f\n";
            }
            $currentStream .= "0.145 0.145 0.145 rg\n";
            foreach (array_values($row) as $idx => $cell) {
                $x = $margin + ($idx * $colW) + 4;
                $text = self::truncate((string) $cell, max(10, (int) ($colW / 4.6)));
                $currentStream .= "BT /F1 8 Tf {$x} " . ($y - 11) . " Td (" . self::pdfEsc($text) . ") Tj ET\n";
            }
            $currentStream .= "0.886 0.890 0.871 RG\n0.4 w\n{$margin} " . ($y - 16) . " m " . ($margin + $usableW) . " " . ($y - 16) . " l S\n";
            $y -= 17;
        }

        $pages[] = $currentStream;

        // Add page footers
        $totalPages = count($pages);
        foreach ($pages as $pIdx => &$pStream) {
            $pStream .= "0.365 0.373 0.357 rg\nBT /F1 8 Tf {$margin} 22 Td (" . self::pdfEsc("Aureum Finance KES Suite  |  Page " . ($pIdx + 1) . " of {$totalPages}") . ") Tj ET\n";
        }
        unset($pStream);

        $pdf = self::compilePdf($pages, $pageW, $pageH);

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $filename) . '"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
        exit;
    }

    private static function compilePdf(array $pageStreams, int $w, int $h): string
    {
        $objects = [];
        // 1: Catalog, 2: Pages, 3: Font F1 (Helvetica), 4: Font F2 (Helvetica-Bold)
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";

        $pageIds = [];
        $nextId = 5;
        foreach ($pageStreams as $stream) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $len = strlen($stream);
            $objects[$contentId] = "<< /Length {$len} >>\nstream\n{$stream}\nendstream";
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$w} {$h}] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contentId} 0 R >>";
            $pageIds[] = "{$pageId} 0 R";
        }

        $objects[2] = "<< /Type /Pages /Kids [" . implode(' ', $pageIds) . "] /Count " . count($pageIds) . " >>";
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        ksort($objects);

        $out = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($out);
            $out .= "{$id} 0 obj\n{$body}\nendobj\n";
        }
        $xrefOffset = strlen($out);
        $count = count($objects) + 1;
        $out .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $out .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $out .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";
        return $out;
    }

    private static function pdfEsc(string $text): string
    {
        $clean = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($clean === false) {
            $clean = preg_replace('/[^\x20-\x7E]/', '', $text) ?? '';
        }
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $clean);
    }

    private static function truncate(string $text, int $max): string
    {
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        return mb_substr($text, 0, max(1, $max - 2)) . '..';
    }
}
