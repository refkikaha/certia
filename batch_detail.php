<?php
require __DIR__ . '/config.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare(
    "SELECT b.*, t.name AS template_name FROM batches b JOIN templates t ON t.id = b.template_id WHERE b.id = ?"
);
$stmt->execute([$id]);
$batch = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$batch) {
    flash('error', 'Riwayat generate tidak ditemukan.');
    redirect('/batch_list.php');
}

$rowsStmt = db()->prepare("SELECT * FROM batch_rows WHERE batch_id = ? ORDER BY row_index");
$rowsStmt->execute([$id]);
$rows = $rowsStmt->fetchAll(PDO::FETCH_ASSOC);

$doneCount = count(array_filter($rows, fn($r) => $r['status'] === 'done'));
$failedCount = count($rows) - $doneCount;

$expiresAt = (new DateTime($batch['created_at']))->modify('+' . RETENTION_DAYS_GENERATED . ' days');

$pageTitle = 'Hasil Generate #' . $id;
require __DIR__ . '/partials/header.php';
?>

<h2>Hasil Generate: <?= e($batch['template_name']) ?></h2>

<div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
    <div>
        <span class="badge badge-<?= e($batch['status']) ?>"><?= e(strtoupper($batch['status'])) ?></span>
        <p style="margin:8px 0 0;">✅ <?= $doneCount ?> berhasil &nbsp; <?php if ($failedCount): ?>❌ <?= $failedCount ?> gagal<?php endif; ?></p>
        <p class="helper-text">File ZIP akan otomatis dihapus dari server sekitar <?= $expiresAt->format('d M Y') ?> (retensi <?= RETENTION_DAYS_GENERATED ?> hari). Download sekarang ya bro.</p>
    </div>
    <?php if ($batch['status'] === 'done' && $batch['zip_path'] && file_exists(BASE_DIR . '/' . $batch['zip_path'])): ?>
        <a href="/download.php?id=<?= $id ?>" class="btn btn-accent">⬇ Download ZIP (<?= $doneCount ?> file)</a>
    <?php endif; ?>
</div>

<div class="card">
    <h3>Detail per Baris</h3>
    <table>
        <thead><tr><th>#</th><th>Data</th><th>Status</th><th>File</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <?php $data = json_decode($r['data_json'], true) ?: []; ?>
            <tr>
                <td><?= (int)$r['row_index'] ?></td>
                <td><?= e(implode(', ', array_map(fn($k,$v) => "$k: $v", array_keys($data), $data))) ?></td>
                <td><span class="badge badge-<?= $r['status'] === 'done' ? 'done' : 'failed' ?>"><?= e($r['status']) ?></span></td>
                <td><?= $r['output_file'] ? e($r['output_file']) : '—' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<a href="/batch_list.php" class="btn btn-sm">← Riwayat Generate Lainnya</a>

<?php require __DIR__ . '/partials/footer.php'; ?>
