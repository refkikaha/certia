<?php
require __DIR__ . '/config.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare("SELECT * FROM batches WHERE id = ?");
$stmt->execute([$id]);
$batch = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$batch || !$batch['zip_path']) {
    http_response_code(404);
    die('File tidak ditemukan.');
}

$fullPath = BASE_DIR . '/' . $batch['zip_path'];

// Pastikan path hasil resolve tetap di dalam GENERATED_DIR (cegah path traversal)
$realPath = realpath($fullPath);
if ($realPath === false || strpos($realPath, realpath(GENERATED_DIR)) !== 0) {
    http_response_code(403);
    die('Akses ditolak.');
}

if (!file_exists($realPath)) {
    http_response_code(404);
    die('File sudah dihapus (lewat masa retensi server).');
}

header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="sertifikat_batch_' . $id . '.zip"');
header('Content-Length: ' . filesize($realPath));
readfile($realPath);
