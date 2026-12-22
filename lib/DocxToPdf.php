<?php
/**
 * Konversi .docx ke .pdf pakai LibreOffice headless (command line).
 *
 * PENTING: server LXC butuh LibreOffice ter-install:
 *   sudo apt install libreoffice --no-install-recommends
 * (atau minimal: libreoffice-writer)
 *
 * Kenapa bukan PHP murni? Karena convert docx->pdf butuh rendering engine
 * layout dokumen (font metrics, page break, dll) yang gak realistis ditulis manual.
 * LibreOffice headless ini pendekatan paling umum dipakai untuk kebutuhan ini
 * di server self-hosted, tanpa perlu API eksternal/berbayar.
 */
class DocxToPdf
{
    public static function isAvailable(): bool
    {
        $check = shell_exec('which soffice libreoffice 2>/dev/null');
        return !empty(trim((string) $check));
    }

    public static function convert(string $docxPath, string $outputDir): string
    {
        if (!self::isAvailable()) {
            throw new RuntimeException(
                'LibreOffice belum terinstall di server. Jalankan: sudo apt install libreoffice-writer'
            );
        }

        $binary = trim((string) shell_exec('which soffice 2>/dev/null')) ?: 'libreoffice';

        // LibreOffice butuh folder "profile" (home) yang bisa ditulis untuk nyimpen
        // config/cache-nya sendiri. User web server (www-data) biasanya gak punya folder
        // home yang writable, jadi kita kasih folder sementara khusus di /tmp per proses
        // convert (juga sekalian mencegah konflik kalau ada beberapa convert barengan).
        $profileDir = sys_get_temp_dir() . '/lo_profile_' . uniqid();
        mkdir($profileDir, 0700, true);

        $cmd = sprintf(
            'HOME=%s %s --headless --norestore -env:UserInstallation=file://%s --convert-to pdf --outdir %s %s 2>&1',
            escapeshellarg($profileDir),
            escapeshellcmd($binary),
            escapeshellarg($profileDir . '/lo_config'),
            escapeshellarg($outputDir),
            escapeshellarg($docxPath)
        );

        exec($cmd, $output, $exitCode);

        // Bersihkan folder profile sementara, gak perlu disimpan
        self::deleteDir($profileDir);

        $expectedPdf = $outputDir . '/' . pathinfo($docxPath, PATHINFO_FILENAME) . '.pdf';

        if ($exitCode !== 0 || !file_exists($expectedPdf)) {
            throw new RuntimeException(
                'Gagal convert docx ke PDF. Output LibreOffice: ' . implode("\n", $output)
            );
        }

        return $expectedPdf;
    }

    private static function deleteDir(string $dir): void
    {
        if (!is_dir($dir)) return;
        $items = array_diff(scandir($dir), ['.', '..']);
        foreach ($items as $item) {
            $path = $dir . '/' . $item;
            is_dir($path) ? self::deleteDir($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}
