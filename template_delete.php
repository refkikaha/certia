<?php
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/templates.php');
}

$id = (int) ($_POST['id'] ?? 0);
$stmt = db()->prepare("SELECT * FROM templates WHERE id = ?");
$stmt->execute([$id]);
$template = $stmt->fetch(PDO::FETCH_ASSOC);

if ($template) {
    // Hapus dulu semua batch & file hasil generate yang masih nempel ke template ini
    // (batch_rows ikut kehapus otomatis lewat ON DELETE CASCADE, tapi batches sendiri
    // sengaja gak di-cascade dari skema awal, jadi harus dibersihkan manual di sini).
    $batchStmt = db()->prepare("SELECT * FROM batches WHERE template_id = ?");
    $batchStmt->execute([$id]);
    $batches = $batchStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($batches as $batch) {
        if ($batch['zip_path']) {
            $zipFull = BASE_DIR . '/' . $batch['zip_path'];
            if (file_exists($zipFull)) @unlink($zipFull);
        }
        $batchDir = GENERATED_DIR . '/batch_' . $batch['id'];
        if (is_dir($batchDir)) {
            foreach (glob($batchDir . '/*') as $f) {
                if (is_file($f)) @unlink($f);
            }
            @rmdir($batchDir);
        }
    }

    $delBatches = db()->prepare("DELETE FROM batches WHERE template_id = ?");
    $delBatches->execute([$id]);

    // Hapus file fisik template
    $path = BASE_DIR . '/' . $template['file_path'];
    if (file_exists($path)) @unlink($path);

    // Hapus record template (template_fields ikut kehapus via ON DELETE CASCADE)
    $del = db()->prepare("DELETE FROM templates WHERE id = ?");
    $del->execute([$id]);

    flash('ok', 'Template "' . $template['name'] . '" beserta ' . count($batches) . ' riwayat generate terkait berhasil dihapus.');
} else {
    flash('error', 'Template tidak ditemukan.');
}

redirect('/templates.php');
