<?php
require __DIR__ . '/config.php';

$templateId = (int) ($_GET['template_id'] ?? $_POST['template_id'] ?? 0);
$stmt = db()->prepare("SELECT * FROM templates WHERE id = ?");
$stmt->execute([$templateId]);
$template = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$template) {
    flash('error', 'Template tidak ditemukan.');
    redirect('/templates.php');
}

// Ambil daftar field yang perlu di-mapping (dari image fields atau docx placeholders)
if ($template['type'] === 'image') {
    $fstmt = db()->prepare("SELECT field_key FROM template_fields WHERE template_id = ?");
    $fstmt->execute([$templateId]);
    $requiredFields = array_column($fstmt->fetchAll(PDO::FETCH_ASSOC), 'field_key');
} else {
    try {
        $requiredFields = DocxMerge::findPlaceholders(BASE_DIR . '/' . $template['file_path']);
    } catch (Throwable $ex) {
        $requiredFields = [];
    }
}

if (empty($requiredFields)) {
    flash('error', 'Template ini belum punya field/placeholder sama sekali. Atur dulu sebelum generate.');
    redirect($template['type'] === 'image' ? '/template_editor.php?id=' . $templateId : '/template_docx_fields.php?id=' . $templateId);
}

$previewData = null;
$excelTempName = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['excel_file'])) {
    $file = $_FILES['excel_file'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        flash('error', 'Upload Excel gagal, coba lagi.');
        redirect('/excel_upload.php?template_id=' . $templateId);
    }
    if ($file['size'] > MAX_EXCEL_SIZE) {
        flash('error', 'File Excel kemaksa besar (maks ' . (MAX_EXCEL_SIZE / 1024 / 1024) . ' MB).');
        redirect('/excel_upload.php?template_id=' . $templateId);
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXCEL_EXT, true)) {
        flash('error', 'File harus format .xlsx.');
        redirect('/excel_upload.php?template_id=' . $templateId);
    }

    // Simpan sementara di temp (akan dihapus otomatis oleh cron, atau segera setelah diproses generate)
    $excelTempName = uniqid('excel_') . '.xlsx';
    $tempPath = UPLOAD_TEMP_DIR . '/' . $excelTempName;
    move_uploaded_file($file['tmp_name'], $tempPath);

    try {
        $previewData = XlsxReader::read($tempPath);
    } catch (Throwable $ex) {
        flash('error', 'Gagal membaca file Excel: ' . $ex->getMessage());
        @unlink($tempPath);
        redirect('/excel_upload.php?template_id=' . $templateId);
    }

    if (empty($previewData['rows'])) {
        flash('error', 'File Excel gak punya data (cuma header atau kosong).');
        @unlink($tempPath);
        redirect('/excel_upload.php?template_id=' . $templateId);
    }

    // ==== Cek batas baris per file & kuota harian (sebelum lanjut ke tahap mapping) ====
    $rowCount = count($previewData['rows']);
    if ($rowCount > MAX_ROWS_PER_BATCH) {
        flash('error', "File Excel berisi {$rowCount} baris, maksimal " . MAX_ROWS_PER_BATCH
            . " baris per file. Pecah jadi beberapa file Excel lalu generate bergantian ya.");
        @unlink($tempPath);
        redirect('/excel_upload.php?template_id=' . $templateId);
    }
    $sisa = Quota::remaining();
    if ($sisa !== null && $rowCount > $sisa) {
        flash('error', "Kuota harian tidak cukup: file ini {$rowCount} baris, sisa kuota hari ini {$sisa} sertifikat. "
            . "Kuota direset jam 00:00 WITA.");
        @unlink($tempPath);
        redirect('/excel_upload.php?template_id=' . $templateId);
    }
}

$pageTitle = 'Upload Excel — ' . $template['name'];
require __DIR__ . '/partials/header.php';
?>

<div class="steps">
    <div class="step done">1. Template</div>
    <div class="step active">2. Upload Excel</div>
    <div class="step">3. Cocokkan Kolom</div>
    <div class="step">4. Generate</div>
</div>

<h2>Upload Data Excel: <?= e($template['name']) ?></h2>

<?php if (!$previewData): ?>
<div class="card">
    <p>Field/placeholder yang perlu diisi dari Excel: 
        <?php foreach ($requiredFields as $rf): ?>
            <span class="badge">{{<?= e($rf) ?>}}</span>
        <?php endforeach; ?>
    </p>
    <form action="/excel_upload.php" method="post" enctype="multipart/form-data">
        <input type="hidden" name="template_id" value="<?= $templateId ?>">
        <label>File Excel (.xlsx)</label>
        <input type="file" name="excel_file" accept=".xlsx" required>
        <p class="helper-text">Baris pertama dianggap header kolom. Setiap baris berikutnya = 1 sertifikat.</p>
        <?php $sisaKuota = Quota::remaining(); ?>
        <p class="helper-text">
            Maksimal <strong><?= MAX_ROWS_PER_BATCH ?></strong> baris per file.
            <?php if ($sisaKuota === null): ?>
                Kuota harian: <strong>tanpa batas</strong>.
            <?php else: ?>
                Sisa kuota hari ini: <strong><?= $sisaKuota ?></strong> dari <?= DAILY_LIMIT_PER_IP ?> sertifikat (reset 00:00 WITA).
            <?php endif; ?>
        </p>
        <div style="margin-top:18px;">
            <button type="submit" class="btn btn-accent">Upload & Preview</button>
        </div>
    </form>
</div>
<?php else: ?>

<div class="card">
    <h3>Preview Data (<?= count($previewData['rows']) ?> baris ditemukan)</h3>
    <div style="overflow-x:auto;">
    <table>
        <thead>
            <tr><?php foreach ($previewData['headers'] as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr>
        </thead>
        <tbody>
            <?php foreach (array_slice($previewData['rows'], 0, 5) as $row): ?>
                <tr><?php foreach ($previewData['headers'] as $h): ?><td><?= e($row[$h] ?? '') ?></td><?php endforeach; ?></tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php if (count($previewData['rows']) > 5): ?>
        <p class="helper-text">...dan <?= count($previewData['rows']) - 5 ?> baris lainnya.</p>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Cocokkan Kolom Excel → Field Sertifikat</h3>
    <form action="/generate.php" method="post">
        <input type="hidden" name="template_id" value="<?= $templateId ?>">
        <input type="hidden" name="excel_temp" value="<?= e($excelTempName) ?>">

        <?php foreach ($requiredFields as $rf): ?>
            <label>Field <code>{{<?= e($rf) ?>}}</code> diisi dari kolom Excel:</label>
            <select name="mapping[<?= e($rf) ?>]" required>
                <option value="">-- pilih kolom --</option>
                <?php foreach ($previewData['headers'] as $h): ?>
                    <option value="<?= e($h) ?>" <?= strcasecmp($h, $rf) === 0 ? 'selected' : '' ?>><?= e($h) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endforeach; ?>

        <label>Pola Nama File Output</label>
        <input type="text" name="filename_pattern" value="Sertifikat_{nomor}_{<?= e($requiredFields[0]) ?>}" required>
        <p class="helper-text">
            Pakai <code>{nomor}</code> untuk nomor urut otomatis, atau <code>{nama_field}</code> untuk ambil dari data
            (contoh: <code>{<?= e($requiredFields[0]) ?>}</code>). Karakter aneh & spasi otomatis dibersihkan.
        </p>

        <div style="margin-top:18px;">
            <button type="submit" class="btn btn-accent">🚀 Generate <?= count($previewData['rows']) ?> Sertifikat</button>
        </div>
    </form>
</div>

<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
