<?php
require __DIR__ . '/config.php';

$batches = db()->query(
    "SELECT b.*, t.name AS template_name FROM batches b JOIN templates t ON t.id = b.template_id ORDER BY b.created_at DESC"
)->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Riwayat Generate';
require __DIR__ . '/partials/header.php';
?>

<h2>Riwayat Generate Sertifikat</h2>

<?php if (empty($batches)): ?>
    <div class="card empty-state">Belum ada riwayat generate.</div>
<?php else: ?>
    <?php foreach ($batches as $b): ?>
        <?php
            $zipExists = $b['zip_path'] && file_exists(BASE_DIR . '/' . $b['zip_path']);
        ?>
        <div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
            <div>
                <h3 style="margin-bottom:4px;"><?= e($b['template_name']) ?> <span class="helper-text">#<?= (int)$b['id'] ?></span></h3>
                <span class="badge badge-<?= e($b['status']) ?>"><?= e(strtoupper($b['status'])) ?></span>
                <span class="helper-text"><?= (int)$b['total_rows'] ?> baris — <?= e($b['created_at']) ?></span>
                <?php if (!$zipExists && $b['status'] === 'done'): ?>
                    <span class="helper-text" style="color:#c0392b;"> · File ZIP sudah kehapus (lewat masa retensi)</span>
                <?php endif; ?>
            </div>
            <div style="display:flex; gap:8px;">
                <a class="btn btn-sm" href="/batch_detail.php?id=<?= (int)$b['id'] ?>">Detail</a>
                <?php if ($zipExists): ?>
                    <a class="btn btn-sm btn-accent" href="/download.php?id=<?= (int)$b['id'] ?>">Download</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
