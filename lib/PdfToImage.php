<?php
/**
 * Convert halaman pertama file PDF jadi gambar PNG kualitas tinggi,
 * pakai pdftoppm (bagian dari poppler-utils) via command line.
 *
 * PENTING: server butuh poppler-utils ter-install:
 *   sudo apt install poppler-utils
 *
 * Setelah dikonversi, PDF diperlakukan persis seperti template gambar biasa
 * (posisi teks diatur visual pakai ImageCertificate + editor drag-and-drop).
 */
class PdfToImage
{
    public static function isAvailable(): bool
    {
        $check = shell_exec('which pdftoppm 2>/dev/null');
        return !empty(trim((string) $check));
    }

    /**
     * @param string $pdfPath path file PDF sumber
     * @param string $outputPngPath path file PNG hasil (tanpa ekstensi, pdftoppm akan nambahin sendiri)
     * @param int $dpi resolusi hasil convert, 200 cukup tajam buat dicetak
     * @return string path final file PNG yang dihasilkan
     */
    public static function convertFirstPage(string $pdfPath, string $outputPngPath, int $dpi = 200): string
    {
        if (!self::isAvailable()) {
            throw new RuntimeException(
                'poppler-utils belum terinstall di server. Jalankan: sudo apt install poppler-utils'
            );
        }

        // pdftoppm otomatis nambahin suffix "-1" (nomor halaman) + ".png" di akhir nama file.
        // Kita kasih prefix tanpa ekstensi, lalu cari hasilnya setelahnya.
        $prefix = preg_replace('/\.png$/', '', $outputPngPath);

        $cmd = sprintf(
            'pdftoppm -png -r %d -f 1 -l 1 -singlefile %s %s 2>&1',
            $dpi,
            escapeshellarg($pdfPath),
            escapeshellarg($prefix)
        );

        exec($cmd, $output, $exitCode);

        // -singlefile bikin pdftoppm nulis langsung ke "{prefix}.png" tanpa suffix nomor halaman
        $expected = $prefix . '.png';

        if ($exitCode !== 0 || !file_exists($expected)) {
            throw new RuntimeException(
                'Gagal convert PDF ke gambar. Output: ' . implode("\n", $output)
            );
        }

        return $expected;
    }
}
