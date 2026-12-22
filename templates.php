<?php
require __DIR__ . '/config.php';

$templates = db()->query("SELECT * FROM templates ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Daftar Template';
require __DIR__ . '/partials/header.php';
?>

<h2>Template Sertifikat</h2>

<div class="card">
    <h3>+ Upload Template Baru</h3>
    <form action="/template_upload.php" method="post" enctype="multipart/form-data">
        <label>Nama Template</label>
        <input type="text" name="name" placeholder="Contoh: Sertifikat Seminar TI 2026" required>

        <label>File Template (PNG, JPG, PDF, atau DOCX)</label>
        <input type="file" name="template_file" accept=".png,.jpg,.jpeg,.pdf,.docx" required>
        <p class="helper-text">
            Gambar (PNG/JPG) atau PDF: posisi teks nanti diatur visual dengan klik di preview. PDF otomatis dikonversi jadi gambar dari halaman pertamanya.<br>
            Word (.docx): taruh placeholder di dokumen, misal <code>{{nama}}</code>, <code>{{tanggal}}</code>, <code>{{nomor}}</code>.
        </p>

        <div style="margin-top:18px;">
            <button type="submit" class="btn btn-accent">Upload Template</button>
        </div>
    </form>
</div>

<h3>Template Tersimpan</h3>
<?php if (empty($templates)): ?>
    <div class="card empty-state">Belum ada template. Upload dulu di form atas ya bro.</div>
<?php else: ?>
    <?php foreach ($templates as $t): ?>
        <div class="card" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
            <div>
                <h3 style="margin-bottom:4px;"><?= e($t['name']) ?></h3>
                <span class="badge"><?= $t['type'] === 'image' ? 'Gambar' : 'Word (docx)' ?></span>
                <span class="helper-text">Dibuat <?= e($t['created_at']) ?></span>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <?php if ($t['type'] === 'image'): ?>
                    <a class="btn btn-sm" href="/template_editor.php?id=<?= (int)$t['id'] ?>">Atur Posisi Teks</a>
                <?php else: ?>
                    <a class="btn btn-sm" href="/template_docx_fields.php?id=<?= (int)$t['id'] ?>">Lihat Placeholder</a>
                <?php endif; ?>
                <a class="btn btn-sm btn-blue" href="/excel_upload.php?template_id=<?= (int)$t['id'] ?>">Generate Sertifikat →</a>
                <form action="/template_delete.php" method="post" onsubmit="return confirm('Yakin hapus template ini? Semua riwayat batch terkait juga akan hilang.');" style="display:inline;">
                    <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                    <button type="submit" class="btn btn-sm" style="background:#FFD0D0;">Hapus</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
