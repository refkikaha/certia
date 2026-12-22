<?php
/**
 * Pembungkus PDF minimal: taruh SATU gambar JPEG full-page ke dalam file PDF,
 * ditulis manual sesuai spesifikasi PDF (tanpa TCPDF/FPDF/Imagick).
 * Ukuran halaman PDF dibuat mengikuti rasio gambar (dalam satuan point, 96 DPI).
 */
class SimplePdf
{
    /**
     * @param string $jpegPath path file JPEG yang mau dibungkus jadi PDF
     * @param string $outputPath path file .pdf hasil
     */
    public static function fromJpeg(string $jpegPath, string $outputPath): void
    {
        $imgData = file_get_contents($jpegPath);
        if ($imgData === false) {
            throw new RuntimeException('Gagal membaca file gambar untuk dijadikan PDF.');
        }

        [$pxWidth, $pxHeight] = getimagesize($jpegPath);

        // Konversi px (asumsi 96 DPI) ke point PDF (72 pt / inch)
        $ptWidth = $pxWidth * 72 / 96;
        $ptHeight = $pxHeight * 72 / 96;

        $objects = [];

        // 1) Catalog
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        // 2) Pages
        $objects[2] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>";
        // 3) Page
        $objects[3] = sprintf(
            "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /XObject << /Im0 5 0 R >> >> /Contents 4 0 R >>",
            $ptWidth, $ptHeight
        );
        // 4) Content stream: gambar diskalakan penuh 1 halaman
        $content = sprintf("q\n%.2F 0 0 %.2F 0 0 cm\n/Im0 Do\nQ", $ptWidth, $ptHeight);
        $objects[4] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "\nendstream";
        // 5) Image XObject (JPEG langsung dipakai sebagai DCTDecode, tanpa re-encode)
        $objects[5] = sprintf(
            "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n%s\nendstream",
            $pxWidth, $pxHeight, strlen($imgData), $imgData
        );

        self::write($objects, $outputPath);
    }

    private static function write(array $objects, string $outputPath): void
    {
        $pdf = "%PDF-1.4\n";
        $offsets = [];

        ksort($objects);
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }

        $xrefStart = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefStart}\n%%EOF";

        file_put_contents($outputPath, $pdf);
    }
}
