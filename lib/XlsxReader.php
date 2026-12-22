<?php
/**
 * Pembaca file .xlsx sederhana tanpa dependency (PhpSpreadsheet dll).
 * File .xlsx sebenarnya adalah ZIP berisi XML, jadi kita baca langsung
 * pakai ZipArchive + SimpleXML. Cukup buat kebutuhan baca data tabular sheet pertama.
 */
class XlsxReader
{
    /**
     * Baca sheet pertama dari file xlsx.
     * @return array{headers: string[], rows: array[]}
     */
    public static function read(string $filePath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('Gagal membuka file Excel (bukan file .xlsx yang valid).');
        }

        // 1. Baca shared strings (kalau ada)
        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $sharedStrings = self::parseSharedStrings($ssXml);
        }

        // 2. Cari sheet pertama lewat workbook.xml + rels (biasanya sheet1.xml, tapi kita cek rels biar aman)
        $sheetPath = self::findFirstSheetPath($zip);
        if ($sheetPath === null) {
            $zip->close();
            throw new RuntimeException('Tidak ditemukan sheet di dalam file Excel.');
        }

        $sheetXml = $zip->getFromName($sheetPath);
        $zip->close();

        if ($sheetXml === false) {
            throw new RuntimeException('Gagal membaca isi sheet Excel.');
        }

        return self::parseSheet($sheetXml, $sharedStrings);
    }

    private static function findFirstSheetPath(ZipArchive $zip): ?string
    {
        // Coba path default paling umum dulu
        if ($zip->locateName('xl/worksheets/sheet1.xml') !== false) {
            return 'xl/worksheets/sheet1.xml';
        }
        // Fallback: cari file apapun di xl/worksheets/
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name)) {
                return $name;
            }
        }
        return null;
    }

    private static function parseSharedStrings(string $xml): array
    {
        $result = [];
        $sxml = simplexml_load_string($xml);
        if ($sxml === false) return $result;

        foreach ($sxml->si as $si) {
            if (isset($si->t)) {
                $result[] = (string) $si->t;
            } else {
                // String dengan formatting campuran (rich text) -> gabung semua <r><t>
                $text = '';
                foreach ($si->r as $r) {
                    $text .= (string) $r->t;
                }
                $result[] = $text;
            }
        }
        return $result;
    }

    private static function parseSheet(string $xml, array $sharedStrings): array
    {
        $sxml = simplexml_load_string($xml);
        if ($sxml === false) {
            throw new RuntimeException('Format XML sheet Excel tidak valid.');
        }

        $allRows = [];
        $maxCol = 0;

        foreach ($sxml->sheetData->row as $row) {
            $rowData = [];
            foreach ($row->c as $cell) {
                $ref = (string) $cell['r']; // misal "B4"
                $colIndex = self::colLetterToIndex(preg_replace('/\d+/', '', $ref));
                $type = (string) $cell['t'];
                $value = '';

                if ($type === 's') {
                    // shared string index
                    $idx = (int) $cell->v;
                    $value = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = (string) ($cell->is->t ?? '');
                } elseif ($type === 'str') {
                    $value = (string) $cell->v;
                } else {
                    // angka / default
                    $value = (string) $cell->v;
                }

                $rowData[$colIndex] = $value;
                if ($colIndex > $maxCol) $maxCol = $colIndex;
            }
            ksort($rowData);
            $allRows[] = $rowData;
        }

        if (empty($allRows)) {
            return ['headers' => [], 'rows' => []];
        }

        // Baris pertama dianggap header
        $headerRow = array_shift($allRows);
        $headers = [];
        for ($c = 0; $c <= $maxCol; $c++) {
            $headers[$c] = trim((string) ($headerRow[$c] ?? ''));
        }
        // Buang kolom trailing yang headernya kosong
        while (!empty($headers) && end($headers) === '') {
            array_pop($headers);
        }

        $rows = [];
        foreach ($allRows as $r) {
            $rowArr = [];
            $isEmpty = true;
            foreach (array_keys($headers) as $c) {
                $val = trim((string) ($r[$c] ?? ''));
                if ($val !== '') $isEmpty = false;
                $rowArr[$headers[$c] !== '' ? $headers[$c] : ('kolom_' . $c)] = $val;
            }
            if (!$isEmpty) {
                $rows[] = $rowArr;
            }
        }

        return ['headers' => array_values($headers), 'rows' => $rows];
    }

    private static function colLetterToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return $index - 1; // zero-based
    }
}
