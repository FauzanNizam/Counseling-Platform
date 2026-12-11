<?php

namespace App\Libraries;

class SimplePdf
{
    public function generate(string $title, array $lines): string
    {
        $safeTitle = $this->pdfText($title);
        $text = "BT\n/F1 16 Tf\n50 790 Td\n({$safeTitle}) Tj\n/F1 11 Tf\n";

        $y = 760;
        foreach ($lines as $line) {
            $line = $this->pdfText((string) $line);
            if ($line === '') {
                $line = ' ';
            }

            $wrapped = str_split($line, 95);
            foreach ($wrapped as $part) {
                $text .= "0 -18 Td\n({$part}) Tj\n";
                $y -= 18;
                if ($y < 40) {
                    break;
                }
            }
            if ($y < 40) {
                break;
            }
        }

        $text .= "\nET";

        $objects = [
            "<< /Type /Catalog /Pages 2 0 R >>",
            "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>",
            "<< /Length " . strlen($text) . " >>\nstream\n" . $text . "\nendstream",
            "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xref . "\n%%EOF";

        return $pdf;
    }

    private function pdfText(string $text): string
    {
        $text = preg_replace('/\s+/u', ' ', trim($text)) ?? '';
        $text = str_replace(
            ['–', '—', '•', '“', '”', '‘', '’'],
            ['-', '-', '-', '"', '"', "'", "'"],
            $text
        );
        $text = iconv('UTF-8', 'Windows-1252//IGNORE', $text) ?: '';
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}
