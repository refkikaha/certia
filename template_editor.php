<?php
require __DIR__ . '/config.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare("SELECT * FROM templates WHERE id = ? AND type = 'image'");
$stmt->execute([$id]);
$template = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$template) {
    flash('error', 'Template tidak ditemukan.');
    redirect('/templates.php');
}

$fieldsStmt = db()->prepare("SELECT * FROM template_fields WHERE template_id = ? ORDER BY id");
$fieldsStmt->execute([$id]);
$fields = $fieldsStmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Atur Posisi Teks — ' . $template['name'];
require __DIR__ . '/partials/header.php';
?>

<style>
<?php foreach (FONT_CATALOG as $fk => $fv): ?>
@font-face { font-family: 'cert-<?= e($fk) ?>'; src: url('/assets/fonts/<?= e($fv[1]) ?>') format('truetype'); font-display: swap; }
<?php endforeach; ?>
#fontPreview { border: var(--border-w) solid var(--ink); background: #FAF7EC; padding: 14px 10px; margin-top: 8px;
               text-align: center; font-size: 30px; line-height: 1.3; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
</style>

<h2>Atur Posisi Teks: <?= e($template['name']) ?></h2>
<p class="helper-text">Klik di mana saja pada gambar untuk menambah field teks baru (misal nama, tanggal, nomor). Geser (drag) marker buat reposisi. Klik tombol hapus di daftar kanan buat menghapus field.</p>

<div class="grid grid-2">
    <div class="card">
        <h3>Preview Template</h3>
        <div class="canvas-wrap" id="canvasWrap" data-w="<?= (int)$template['image_width'] ?>" data-h="<?= (int)$template['image_height'] ?>">
            <img src="/<?= e($template['file_path']) ?>" id="tplImage" alt="Template">
            <?php foreach ($fields as $f): ?>
                <div class="field-marker" data-id="<?= (int)$f['id'] ?>"
                     style="left:<?= (float)$f['pos_x'] ?>%; top:<?= (float)$f['pos_y'] ?>%; font-family:'cert-<?= e(font_key($f['font_family'] ?? null)) ?>', var(--font-mono);">
                    {{<?= e($f['field_key']) ?>}}
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <h3>Daftar Field (<span id="fieldCount"><?= count($fields) ?></span>)</h3>
        <div id="fieldList">
            <?php foreach ($fields as $f): ?>
                <div class="field-list-item" data-id="<?= (int)$f['id'] ?>">
                    <span>{{<?= e($f['field_key']) ?>}} — <?= (int)$f['font_size'] ?>px — <?= e(FONT_CATALOG[font_key($f['font_family'] ?? null)][0]) ?> — <?= e($f['align']) ?></span>
                    <div style="display:flex; gap:6px;">
                        <button class="btn btn-sm btn-edit-field" data-id="<?= (int)$f['id'] ?>" type="button">Edit</button>
                        <button class="btn btn-sm btn-del-field" data-id="<?= (int)$f['id'] ?>" type="button" style="background:#FFD0D0;">Hapus</button>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (empty($fields)): ?>
                <p class="helper-text" id="emptyFieldHint">Belum ada field. Klik di gambar sebelah kiri buat mulai.</p>
            <?php endif; ?>
        </div>

        <div style="margin-top:24px; border-top:2px dashed #999; padding-top:16px;">
            <a href="/excel_upload.php?template_id=<?= (int)$template['id'] ?>" class="btn btn-accent">Lanjut: Upload Excel →</a>
            <a href="/templates.php" class="btn btn-sm">← Kembali</a>
        </div>
    </div>
</div>

<!-- Modal sederhana untuk isi/edit detail field -->
<div id="fieldModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:50; align-items:center; justify-content:center;">
    <div class="card" style="width:360px; max-width:90vw; box-shadow:8px 8px 0 var(--ink);">
        <h3 id="modalTitle">Field Baru</h3>
        <form id="fieldForm">
            <input type="hidden" name="template_id" value="<?= (int)$template['id'] ?>">
            <input type="hidden" name="field_id" id="f_field_id" value="">
            <input type="hidden" name="pos_x" id="f_pos_x" value="0">
            <input type="hidden" name="pos_y" id="f_pos_y" value="0">

            <label>Nama Field (dipakai sebagai nama kolom Excel)</label>
            <input type="text" id="f_field_key" name="field_key" placeholder="nama" required pattern="[a-zA-Z0-9_]+">

            <label>Ukuran Font (px)</label>
            <input type="number" id="f_font_size" name="font_size" value="32" min="8" max="200" required>

            <label>Jenis Font</label>
            <select id="f_font_family" name="font_family">
                <?php
                $grouped = [];
                foreach (FONT_CATALOG as $fk => $fv) { $grouped[$fv[2]][$fk] = $fv[0]; }
                foreach ($grouped as $cat => $items): ?>
                    <optgroup label="<?= e($cat) ?>">
                    <?php foreach ($items as $fk => $label): ?>
                        <option value="<?= e($fk) ?>" style="font-family:'cert-<?= e($fk) ?>'; font-size:18px;"><?= e($label) ?></option>
                    <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
            <div id="fontPreview">Budi Santoso</div>

            <label>Warna Teks</label>
            <input type="color" id="f_font_color" name="font_color" value="#000000" required style="height:44px; padding:4px; cursor:pointer;">

            <label>Perataan</label>
            <select id="f_align" name="align">
                <option value="center">Tengah</option>
                <option value="left">Kiri</option>
                <option value="right">Kanan</option>
            </select>

            <label>Lebar Maksimum Teks (% lebar gambar, buat auto-shrink font)</label>
            <input type="number" id="f_max_width" name="max_width" value="80" min="10" max="100" required>

            <div style="margin-top:18px; display:flex; gap:8px;">
                <button type="submit" class="btn btn-accent">Simpan</button>
                <button type="button" class="btn" id="btnCancelModal">Batal</button>
            </div>
        </form>
    </div>
</div>

<script src="/assets/js/template-editor.js"></script>

<?php require __DIR__ . '/partials/footer.php'; ?>
