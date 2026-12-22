<?php
/**
 * Overlay teks (nama, tanggal, dll) ke atas template gambar (PNG/JPG) pakai GD,
 * dengan auto-shrink font kalau teks kepanjangan biar gak keluar area.
 */
class ImageCertificate
{
    /**
     * @param string $templatePath path gambar template
     * @param array $fields daftar field dari DB: masing2 punya pos_x, pos_y (persen),
     *                       font_size, font_color, align, max_width (persen), field_key
     * @param array $data data row excel: ['nama' => 'Budi', ...] (key harus cocok field_key)
     * @param string $fontPath path file .ttf yang dipakai untuk render teks
     * @return GdImage resource hasil (caller yang tanggung jawab simpan/destroy)
     */
    public static function render(string $templatePath, array $fields, array $data, string $fontPath)
    {
        $ext = strtolower(pathinfo($templatePath, PATHINFO_EXTENSION));
        $src = match ($ext) {
            'png' => imagecreatefrompng($templatePath),
            'jpg', 'jpeg' => imagecreatefromjpeg($templatePath),
            default => throw new RuntimeException('Format template gambar tidak didukung: ' . $ext),
        };

        if ($src === false) {
            throw new RuntimeException('Gagal membaca file template gambar.');
        }

        $width = imagesx($src);
        $height = imagesy($src);

        foreach ($fields as $field) {
            $text = (string) ($data[$field['field_key']] ?? '');
            if ($text === '') continue;

            $color = self::hexToRgb($field['font_color']);
            $colorId = imagecolorallocate($src, $color[0], $color[1], $color[2]);

            // Font per-field (dari katalog). $fontPath dipakai hanya sebagai cadangan.
            $fieldFont = function_exists('font_path') ? font_path($field['font_family'] ?? null) : $fontPath;
            $fontSize = (int) $field['font_size'];
            $maxWidthPx = ($field['max_width'] / 100) * $width;

            // Auto-shrink: kecilkan font sampai teks muat di max_width, minimal 8px
            while ($fontSize > 8) {
                $box = imagettfbbox($fontSize, 0, $fieldFont, $text);
                $textWidth = abs($box[4] - $box[0]);
                if ($textWidth <= $maxWidthPx) break;
                $fontSize -= 1;
            }

            $box = imagettfbbox($fontSize, 0, $fieldFont, $text);
            $textWidth = abs($box[4] - $box[0]);
            $textHeight = abs($box[5] - $box[1]);

            $posX = ($field['pos_x'] / 100) * $width;
            $posY = ($field['pos_y'] / 100) * $height;

            switch ($field['align']) {
                case 'left':
                    $drawX = $posX;
                    break;
                case 'right':
                    $drawX = $posX - $textWidth;
                    break;
                case 'center':
                default:
                    $drawX = $posX - ($textWidth / 2);
                    break;
            }
            // imagettftext menggambar dari baseline kiri-bawah, geser supaya posY = tengah vertikal teks
            $drawY = $posY + ($textHeight / 2);

            imagettftext($src, $fontSize, 0, (int) $drawX, (int) $drawY, $colorId, $fieldFont, $text);
        }

        return $src;
    }

    private static function hexToRgb(string $color): array
    {
        $color = strtolower(trim($color));

        // Dukung beberapa nama warna umum kalau ada yang ngetik manual
        $named = [
            'hitam' => '000000', 'black' => '000000',
            'putih' => 'ffffff', 'white' => 'ffffff',
            'merah' => 'ff0000', 'red' => 'ff0000',
            'biru' => '0000ff', 'blue' => '0000ff',
            'hijau' => '008000', 'green' => '008000',
            'kuning' => 'ffd700', 'yellow' => 'ffd700',
            'emas' => 'c9a227', 'gold' => 'c9a227',
            'abu' => '808080', 'abu-abu' => '808080', 'gray' => '808080', 'grey' => '808080',
        ];
        $hex = $named[$color] ?? ltrim($color, '#');

        // Validasi: harus 3 atau 6 karakter hex, kalau tidak fallback ke hitam
        if (!preg_match('/^([0-9a-f]{3}|[0-9a-f]{6})$/', $hex)) {
            $hex = '000000';
        }
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }
}
