<?php
require __DIR__ . '/config.php';

set_time_limit(0); // generate bisa banyak baris + convert PDF, kasih waktu lebih longgar

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/templates.php');
}

$templateId = (int) $_POST['template_id'];
$excelTemp = basename($_POST['excel_temp'] ?? ''); // basename() cegah path traversal
$mapping = $_POST['mapping'] ?? [];
$filenamePattern = trim($_POST['filename_pattern'] ?? 'Sertifikat_{nomor}');

$stmt = db()->prepare("SELECT * FROM templates WHERE id = ?");
$stmt->execute([$templateId]);
$template = $stmt->fetch(PDO::FETCH_ASSOC);

$excelPath = UPLOAD_TEMP_DIR . '/' . $excelTemp;

if (!$template || !file_exists($excelPath)) {
    flash('error', 'Data gak lengkap atau file Excel sudah kadaluarsa, upload ulang ya.');
    redirect('/excel_upload.php?template_id=' . $templateId);
}

try {
    $excelData = XlsxReader::read($excelPath);
} catch (Throwable $ex) {
    flash('error', 'Gagal membaca Excel: ' . $ex->getMessage());
    redirect('/excel_upload.php?template_id=' . $templateId);
}

// ==== Cek batas baris & pesan kuota harian ====
// Dicek ulang di sini (bukan cuma di excel_upload.php) supaya gak bisa dilewati
// dengan kirim POST langsung ke generate.php.
$totalRows = count($excelData['rows']);
if ($totalRows > MAX_ROWS_PER_BATCH) {
    @unlink($excelPath);
    flash('error', "Maksimal " . MAX_ROWS_PER_BATCH . " baris per file Excel (file ini {$totalRows} baris).");
    redirect('/excel_upload.php?template_id=' . $templateId);
}
if (!Quota::reserve($totalRows)) {
    @unlink($excelPath);
    flash('error', 'Kuota harian tidak cukup (sisa ' . (int) Quota::remaining() . ' sertifikat hari ini). Kuota direset jam 00:00 WITA.');
    redirect('/excel_upload.php?template_id=' . $templateId);
}

// ==== Buat batch record ====
$batchStmt = db()->prepare(
    "INSERT INTO batches (template_id, original_excel_name, filename_pattern, status, total_rows)
     VALUES (?, ?, ?, 'processing', ?)"
);
$batchStmt->execute([$templateId, $excelTemp, $filenamePattern, count($excelData['rows'])]);
$batchId = db()->lastInsertId();

$batchDir = GENERATED_DIR . '/batch_' . $batchId;
mkdir($batchDir, 0755, true);

$errors = [];
$outputFiles = [];

try {
    if ($template['type'] === 'image') {
        $imageFields = db()->prepare("SELECT * FROM template_fields WHERE template_id = ?");
        $imageFields->execute([$templateId]);
        $fields = $imageFields->fetchAll(PDO::FETCH_ASSOC);
        $fontPath = BASE_DIR . '/assets/fonts/PlayfairDisplay.ttf';
        $templateFullPath = BASE_DIR . '/' . $template['file_path'];
    } else {
        $templateFullPath = BASE_DIR . '/' . $template['file_path'];
        if (!DocxToPdf::isAvailable()) {
            throw new RuntimeException('LibreOffice belum terinstall di server, gak bisa convert docx ke PDF.');
        }
    }

    $rowNum = 0;
    foreach ($excelData['rows'] as $row) {
        $rowNum++;

        // Terapkan mapping: field_key => nilai dari kolom excel yang dipilih user
        $data = [];
        foreach ($mapping as $fieldKey => $excelColumn) {
            $data[$fieldKey] = $row[$excelColumn] ?? '';
        }

        $outputBaseName = buildFilename($filenamePattern, $data, $rowNum);

        try {
            if ($template['type'] === 'image') {
                $gd = ImageCertificate::render($templateFullPath, $fields, $data, $fontPath);
                $tmpJpeg = $batchDir . '/_tmp_' . $rowNum . '.jpg';
                imagejpeg($gd, $tmpJpeg, 92);
                imagedestroy($gd);

                $finalPdf = $batchDir . '/' . $outputBaseName . '.pdf';
                SimplePdf::fromJpeg($tmpJpeg, $finalPdf);
                unlink($tmpJpeg);
            } else {
                $tmpDocx = $batchDir . '/_tmp_' . $rowNum . '.docx';
                DocxMerge::merge($templateFullPath, $tmpDocx, $data);
                $convertedPdf = DocxToPdf::convert($tmpDocx, $batchDir);
                $finalPdf = $batchDir . '/' . $outputBaseName . '.pdf';
                rename($convertedPdf, $finalPdf);
                unlink($tmpDocx);
            }

            $outputFiles[] = $finalPdf;

            $rowStmt = db()->prepare(
                "INSERT INTO batch_rows (batch_id, row_index, data_json, output_file, status) VALUES (?, ?, ?, ?, 'done')"
            );
            $rowStmt->execute([$batchId, $rowNum, json_encode($data, JSON_UNESCAPED_UNICODE), basename($finalPdf)]);

        } catch (Throwable $rowEx) {
            $errors[] = "Baris {$rowNum}: " . $rowEx->getMessage();
            $rowStmt = db()->prepare(
                "INSERT INTO batch_rows (batch_id, row_index, data_json, status) VALUES (?, ?, ?, 'failed')"
            );
            $rowStmt->execute([$batchId, $rowNum, json_encode($data, JSON_UNESCAPED_UNICODE)]);
        }
    }

    // ==== Zip semua hasil ====
    $zipPath = GENERATED_DIR . '/batch_' . $batchId . '.zip';
    $zip = new ZipArchive();
    $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    foreach ($outputFiles as $f) {
        $zip->addFile($f, basename($f));
    }
    $zip->close();

    $finalStatus = empty($errors) ? 'done' : (empty($outputFiles) ? 'failed' : 'done');

    $updateStmt = db()->prepare("UPDATE batches SET status = ?, zip_path = ? WHERE id = ?");
    $updateStmt->execute([$finalStatus, 'generated/batch_' . $batchId . '.zip', $batchId]);

    // Catat ke statistik ringan (cuma angka, gak ada data pribadi) biar tetap
    // akurat walau riwayat detailnya nanti kehapus otomatis lewat retensi.
    if (!empty($outputFiles)) {
        $statStmt = db()->prepare("UPDATE stats SET value = value + ? WHERE key = 'total_generated'");
        $statStmt->execute([count($outputFiles)]);
    }
    db()->prepare("UPDATE stats SET value = value + 1 WHERE key = 'total_batches'")->execute();

} catch (Throwable $ex) {
    $errors[] = 'Error umum: ' . $ex->getMessage();
    $updateStmt = db()->prepare("UPDATE batches SET status = 'failed' WHERE id = ?");
    $updateStmt->execute([$batchId]);
}

// ==== Kembalikan kuota untuk baris yang gagal (yang dihitung cuma yang berhasil jadi) ====
Quota::refund($totalRows - count($outputFiles));

// ==== Hapus file excel temp sekarang juga, gak perlu nunggu cron ====
@unlink($excelPath);

if (!empty($errors)) {
    flash('error', count($errors) . ' baris gagal diproses: ' . implode(' | ', array_slice($errors, 0, 5)));
} else {
    flash('ok', 'Berhasil generate ' . count($outputFiles) . ' sertifikat!');
}

redirect('/batch_detail.php?id=' . $batchId);

/**
 * Susun nama file dari pola seperti "Sertifikat_{nomor}_{nama}"
 */
function buildFilename(string $pattern, array $data, int $rowNum): string
{
    $result = str_replace('{nomor}', str_pad((string) $rowNum, 3, '0', STR_PAD_LEFT), $pattern);
    foreach ($data as $key => $value) {
        $result = str_replace('{' . $key . '}', (string) $value, $result);
    }
    return slugify($result);
}
