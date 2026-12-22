<?php
/**
 * Mail-merge sederhana untuk file .docx: cari placeholder {{key}} di
 * word/document.xml lalu ganti dengan nilai dari data, tanpa dependency PhpWord.
 *
 * Catatan: Word kadang memecah teks "{{nama}}" jadi beberapa <w:r> terpisah
 * kalau ada perubahan formatting di tengah kata. Fungsi normalizePlaceholders()
 * di bawah menyatukan run-run yang membentuk pola {{...}} itu dulu sebelum diganti,
 * supaya replace tetap kena walau Word memecah run-nya.
 */
class DocxMerge
{
    /**
     * Cari semua placeholder {{xxx}} yang ada di dalam dokumen.
     * @return string[] daftar nama field unik (tanpa kurung kurawal)
     */
    public static function findPlaceholders(string $docxPath): array
    {
        $xml = self::readDocumentXml($docxPath);
        $flat = self::normalizePlaceholders($xml);

        preg_match_all('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', $flat, $m);
        return array_values(array_unique($m[1]));
    }

    /**
     * Buat salinan docx baru dengan semua placeholder diganti nilai dari $data.
     * $data: ['nama' => 'Budi', 'tanggal' => '20 Agustus 2026', ...]
     */
    public static function merge(string $templatePath, string $outputPath, array $data): void
    {
        if (!copy($templatePath, $outputPath)) {
            throw new RuntimeException('Gagal menyalin template docx.');
        }

        $zip = new ZipArchive();
        if ($zip->open($outputPath) !== true) {
            throw new RuntimeException('Gagal membuka file docx hasil salinan.');
        }

        $xml = $zip->getFromName('word/document.xml');
        if ($xml === false) {
            $zip->close();
            throw new RuntimeException('File docx tidak punya word/document.xml (kemungkinan rusak).');
        }

        $xml = self::normalizePlaceholders($xml);

        foreach ($data as $key => $value) {
            $safeValue = htmlspecialchars((string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8');
            $xml = str_replace('{{' . $key . '}}', $safeValue, $xml);
        }

        $zip->addFromString('word/document.xml', $xml);
        $zip->close();
    }

    private static function readDocumentXml(string $docxPath): string
    {
        $zip = new ZipArchive();
        if ($zip->open($docxPath) !== true) {
            throw new RuntimeException('Gagal membuka file docx.');
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if ($xml === false) {
            throw new RuntimeException('File docx tidak valid (tidak ada word/document.xml).');
        }
        return $xml;
    }

    /**
     * Word memecah "{{nama}}" jadi run terpisah kalau ada spell-check/format
     * di tengah. Trik umum: hapus tag <w:r>...</w:r> internal splitting untuk
     * pola {{...}} dengan mendeteksi kurung kurawal yang terpisah tag lalu
     * menyatukannya. Pendekatan praktis: strip semua tag XML DI ANTARA
     * karakter '{' dan '}' yang berdekatan (dalam window pendek) sehingga
     * placeholder utuh kembali, baru replace teksnya.
     */
    private static function normalizePlaceholders(string $xml): string
    {
        // Ganti pola: { <tag apapun> { -> {{  dan  } <tag apapun> } -> }}
        // dilakukan berulang karena run bisa terpecah lebih dari sekali.
        $prev = null;
        while ($prev !== $xml) {
            $prev = $xml;
            // Satukan run yang memecah di antara dua kurung buka/tutup atau di tengah nama field
            $xml = preg_replace('/\{(\s*<[^>]+>\s*)+\{/u', '{{', $xml);
            $xml = preg_replace('/\}(\s*<[^>]+>\s*)+\}/u', '}}', $xml);
            $xml = preg_replace('/\{\{([a-zA-Z0-9_]*)(<[^>]+>)+([a-zA-Z0-9_]*)\}\}/u', '{{$1$3}}', $xml);
        }
        return $xml;
    }
}
