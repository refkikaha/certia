<?php
require __DIR__ . '/config.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare("SELECT * FROM templates WHERE id = ? AND type = 'docx'");
$stmt->execute([$id]);
$template = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$template) {
    flash('error', 'Template tidak ditemukan.');
    redirect('/templates.php');
}

$placeholders = [];
$readError = null;
try {
    $placeholders = DocxMerge::findPlaceholders(BASE_DIR . '/' . $template['file_path']);
} catch (Throwable $ex) {
    $readError = $ex->getMessage();
}

$libreOfficeOk = DocxToPdf::isAvailable();

$pageTitle = 'Placeholder — ' . $template['name'];
require __DIR__ . '/partials/header.php';
?>

<h2>Placeholder: <?= e($template['name']) ?></h2>

<?php if (!$libreOfficeOk): ?>
<div class="flash flash-error">
    ⚠️ LibreOffice belum terinstall di server ini, jadi convert docx→PDF nanti bakal gagal.
    Jalankan <code>sudo apt install libreoffice-writer</code> dulu di server LXC-nya bro.
</div>
<?php endif; ?>

<div class="card">
    <?php if ($readError): ?>
        <p class="flash flash-error"><?= e($readError) ?></p>
    <?php elseif (empty($placeholders)): ?>
        <p>Gak ditemukan placeholder <code>{{...}}</code> di dokumen ini. Edit file Word-nya, tambahin misal <code>{{nama}}</code>, lalu upload ulang sebagai template baru.</p>
    <?php else: ?>
        <p>Sistem otomatis mendeteksi placeholder berikut di dokumen Word kamu. Nanti pas generate, kamu tinggal cocokin tiap placeholder ini dengan kolom di file Excel:</p>
        <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:12px;">
            <?php foreach ($placeholders as $p): ?>
                <span class="badge">{{<?= e($p) ?>}}</span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div style="margin-top:24px; border-top:2px dashed #999; padding-top:16px;">
        <a href="/excel_upload.php?template_id=<?= (int)$template['id'] ?>" class="btn btn-accent">Lanjut: Upload Excel →</a>
        <a href="/templates.php" class="btn btn-sm">← Kembali</a>
    </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
