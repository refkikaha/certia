<?php
/**
 * Halaman admin: atur nama & link pembuat yang tampil di footer.
 * Password admin di-set dari terminal server (cli/set-admin-password.php),
 * hanya hash-nya yang disimpan di database.
 */
require __DIR__ . '/config.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf'];

$hash = setting('admin_password_hash');
$isAdmin = !empty($_SESSION['is_admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        flash('error', 'Sesi kadaluarsa, coba lagi.');
        redirect('/admin.php');
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'login' && $hash !== '') {
        if (password_verify($_POST['password'] ?? '', $hash)) {
            session_regenerate_id(true);
            $_SESSION['is_admin'] = true;
            flash('ok', 'Berhasil masuk.');
        } else {
            sleep(2); // perlambat tebak-tebakan password
            flash('error', 'Password salah.');
        }
        redirect('/admin.php');
    }

    if ($action === 'logout') {
        unset($_SESSION['is_admin']);
        session_regenerate_id(true);
        flash('ok', 'Sudah keluar.');
        redirect('/admin.php');
    }

    if ($action === 'save' && $isAdmin) {
        $name = trim($_POST['creator_name'] ?? '');
        $url  = trim($_POST['creator_url'] ?? '');

        if (mb_strlen($name) > 100) {
            flash('error', 'Nama pembuat maksimal 100 karakter.');
            redirect('/admin.php');
        }
        if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url))) {
            flash('error', 'Link harus diawali http:// atau https://');
            redirect('/admin.php');
        }

        set_setting('creator_name', $name);
        set_setting('creator_url', $url);
        flash('ok', 'Pengaturan footer tersimpan.');
        redirect('/admin.php');
    }

    redirect('/admin.php');
}

$pageTitle = 'Admin';
require __DIR__ . '/partials/header.php';
?>

<h2>⚙️ Admin</h2>

<?php if ($hash === ''): ?>
<div class="card">
    <h3>Password admin belum dibuat</h3>
    <p>Jalankan perintah ini di terminal server, lalu muat ulang halaman ini:</p>
    <pre><code>sudo -u www-data php <?= e(BASE_DIR) ?>/cli/set-admin-password.php</code></pre>
</div>

<?php elseif (!$isAdmin): ?>
<div class="card" style="max-width:420px;">
    <h3>Masuk</h3>
    <form method="post" action="/admin.php">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="login">
        <label>Password</label>
        <input type="password" name="password" required autofocus autocomplete="current-password">
        <div style="margin-top:18px;">
            <button type="submit" class="btn btn-accent">Masuk</button>
        </div>
    </form>
</div>

<?php else: ?>
<div class="card" style="max-width:560px;">
    <h3>Footer "Dibuat oleh"</h3>
    <form method="post" action="/admin.php">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="save">

        <label>Nama pembuat</label>
        <input type="text" name="creator_name" maxlength="100" value="<?= e(setting('creator_name')) ?>" placeholder="contoh: Refki">

        <label>Link (opsional)</label>
        <input type="url" name="creator_url" value="<?= e(setting('creator_url')) ?>" placeholder="https://github.com/refkikaha">
        <p class="helper-text">Kosongkan nama kalau tidak mau menampilkan "Dibuat oleh" di footer.</p>

        <div style="margin-top:18px;">
            <button type="submit" class="btn btn-accent">Simpan</button>
        </div>
    </form>
</div>

<form method="post" action="/admin.php">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="logout">
    <button type="submit" class="btn btn-sm">Keluar</button>
</form>
<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
