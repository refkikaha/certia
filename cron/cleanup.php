<?php
/**
 * Script pembersih otomatis, dijalankan via cron (bukan lewat browser).
 *
 * Yang dibersihkan:
 * 1. File di generated/ (PDF per-sertifikat & ZIP) yang lebih tua dari RETENTION_DAYS_GENERATED,
 *    HANYA untuk batch yang statusnya sudah 'done' atau 'failed' (bukan yang lagi 'processing').
 * 2. File Excel mentah di uploads/temp/ yang lebih tua dari RETENTION_HOURS_TEMP (harusnya sudah
 *    kehapus otomatis pas generate selesai, ini cuma jaring pengaman kalau ada yang batal di tengah jalan).
 *
 * Setup di server (contoh jalan tiap hari jam 2 pagi):
 *   crontab -e
 *   0 2 * * * php /path/ke/sertifikat-app/cron/cleanup.php >> /var/log/sertifikat-cleanup.log 2>&1
 */

require __DIR__ . '/../config.php';

$now = time();
$deletedFiles = 0;
$freedBytes = 0;
$batchesCleaned = 0;

echo "[" . date('Y-m-d H:i:s') . "] Mulai proses cleanup...\n";

// ==== 1. Bersihkan batch hasil generate yang sudah kadaluarsa ====
// Ini FULL DELETE: file fisik (PDF+ZIP) DAN record database (termasuk data_json
// yang berisi nama/NIM peserta) sama-sama dihapus permanen. Sengaja dibuat konsisten
// dengan perilaku hapus manual (template_delete.php), supaya data pribadi peserta
// gak nyisa di database melebihi masa retensi file-nya.
$cutoff = $now - (RETENTION_DAYS_GENERATED * 86400);

$batches = db()->query("SELECT * FROM batches WHERE status IN ('done','failed')")->fetchAll(PDO::FETCH_ASSOC);

foreach ($batches as $batch) {
    $createdTs = strtotime($batch['created_at']);
    if ($createdTs === false || $createdTs > $cutoff) {
        continue; // masih dalam masa retensi
    }

    $zipPath = BASE_DIR . '/' . $batch['zip_path'];
    $batchDir = GENERATED_DIR . '/batch_' . $batch['id'];

    if ($batch['zip_path'] && file_exists($zipPath)) {
        $freedBytes += filesize($zipPath);
        unlink($zipPath);
        $deletedFiles++;
    }

    if (is_dir($batchDir)) {
        foreach (glob($batchDir . '/*') as $f) {
            if (is_file($f)) {
                $freedBytes += filesize($f);
                unlink($f);
                $deletedFiles++;
            }
        }
        rmdir($batchDir);
    }

    // Full delete dari database: batch_rows ikut kehapus otomatis lewat ON DELETE CASCADE
    $del = db()->prepare("DELETE FROM batches WHERE id = ?");
    $del->execute([$batch['id']]);
    $batchesCleaned++;
}

// ==== 2. Bersihkan file Excel temp yang ketinggalan (misal proses generate gagal di tengah) ====
$tempCutoff = $now - (RETENTION_HOURS_TEMP * 3600);
foreach (glob(UPLOAD_TEMP_DIR . '/*') as $f) {
    if (is_file($f) && filemtime($f) < $tempCutoff) {
        $freedBytes += filesize($f);
        unlink($f);
        $deletedFiles++;
    }
}

// ==== 3. Hapus catatan kuota harian (IP + jumlah) yang lebih dari 2 hari ====
$quotaPurged = Quota::purgeOld(2);

$freedMb = round($freedBytes / 1024 / 1024, 2);
echo "[" . date('Y-m-d H:i:s') . "] Selesai. {$batchesCleaned} batch dihapus permanen (file + data), {$deletedFiles} file dihapus, {$freedMb} MB dibebaskan, {$quotaPurged} catatan kuota lama dihapus.\n";
