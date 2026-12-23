<?php
/**
 * Konfigurasi utama aplikasi Generator Sertifikat
 */

// ==== PENGATURAN DASAR ====
define('APP_NAME', 'Generator Sertifikat');
define('BASE_DIR', __DIR__);
define('DATA_DIR', BASE_DIR . '/data');
define('DB_PATH', DATA_DIR . '/database.sqlite');

define('UPLOAD_TEMPLATE_DIR', BASE_DIR . '/uploads/templates');
define('UPLOAD_TEMP_DIR', BASE_DIR . '/uploads/temp');
define('GENERATED_DIR', BASE_DIR . '/generated');

// Berapa hari file hasil generate & temp disimpan sebelum dihapus otomatis oleh cron
define('RETENTION_DAYS_GENERATED', 7);
define('RETENTION_HOURS_TEMP', 2);

// Batas ukuran upload (dicek manual, selain batas dari php.ini)
define('MAX_TEMPLATE_SIZE', 10 * 1024 * 1024); // 10 MB
define('MAX_EXCEL_SIZE', 5 * 1024 * 1024);     // 5 MB

// ==== LIMIT ANTI-SPAM ====
// Maksimal baris (= sertifikat) dalam SATU file Excel. Lebih dari ini, user diminta pecah filenya.
define('MAX_ROWS_PER_BATCH', 1000);
// Maksimal sertifikat per IP per hari (reset jam 00:00 WITA). 0 = tanpa batas.
define('DAILY_LIMIT_PER_IP', 3000);
// IP yang bebas limit harian (misal PC admin/panitia). Contoh: ['30.30.30.50', '192.168.10.25']
define('QUOTA_WHITELIST_IPS', []);

// Ekstensi yang diizinkan
define('ALLOWED_IMAGE_EXT', ['png', 'jpg', 'jpeg']);
define('ALLOWED_PDF_EXT', ['pdf']);
define('ALLOWED_DOCX_EXT', ['docx']);
define('ALLOWED_EXCEL_EXT', ['xlsx']);

// ==== KATALOG FONT (untuk template gambar/PDF) ====
// Key disimpan di database, file diambil dari assets/fonts/. Sengaja pakai daftar tetap
// (bukan nama file dari input user) supaya aman dari path traversal.
define('FONT_DEFAULT', 'playfair');
define('FONT_CATALOG', [
    // key            => [label tampil,                 nama file TTF,            kategori]
    'playfair'   => ['Playfair Display (elegan)',   'PlayfairDisplay.ttf',   'Serif'],
    'cinzel'     => ['Cinzel (klasik formal)',      'Cinzel.ttf',            'Serif'],
    'cormorant'  => ['Cormorant Garamond',          'CormorantGaramond.ttf', 'Serif'],
    'lora'       => ['Lora',                        'Lora.ttf',              'Serif'],
    'baskerville'=> ['Libre Baskerville',           'LibreBaskerville.ttf',  'Serif'],
    'poppins'    => ['Poppins (modern)',            'Poppins-Regular.ttf',   'Sans-serif'],
    'poppinsbold'=> ['Poppins Bold (tebal)',        'Poppins-Bold.ttf',      'Sans-serif'],
    'opensans'   => ['Open Sans',                   'OpenSans.ttf',          'Sans-serif'],
    'roboto'     => ['Roboto',                      'Roboto.ttf',            'Sans-serif'],
    'greatvibes' => ['Great Vibes (tulisan tangan)','GreatVibes.ttf',        'Script'],
    'pinyon'     => ['Pinyon Script (kaligrafi)',   'PinyonScript.ttf',      'Script'],
    'alexbrush'  => ['Alex Brush (tanda tangan)',   'AlexBrush.ttf',         'Script'],
    'dancing'    => ['Dancing Script (santai)',     'DancingScript.ttf',     'Script'],
]);

/** Pastikan key font valid, kalau tidak valid kembalikan font default. */
function font_key(?string $key): string
{
    return ($key !== null && isset(FONT_CATALOG[$key])) ? $key : FONT_DEFAULT;
}

/** Path file TTF untuk key font tertentu (fallback ke default kalau file hilang). */
function font_path(?string $key): string
{
    $dir = BASE_DIR . '/assets/fonts/';
    $path = $dir . FONT_CATALOG[font_key($key)][1];
    return is_file($path) ? $path : $dir . FONT_CATALOG[FONT_DEFAULT][1];
}

// ==== TIMEZONE ====
date_default_timezone_set('Asia/Makassar'); // WITA - sesuaikan kalau perlu

// ==== ERROR REPORTING (matikan display_errors di production!) ====
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// ==== AUTOLOAD LIBRARY INTERNAL ====
spl_autoload_register(function ($class) {
    $file = BASE_DIR . '/lib/' . $class . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

// ==== PASTIKAN FOLDER ADA ====
foreach ([DATA_DIR, UPLOAD_TEMPLATE_DIR, UPLOAD_TEMP_DIR, GENERATED_DIR] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// ==== KONEKSI DATABASE ====
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . DB_PATH);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('PRAGMA foreign_keys = ON;');
    }
    return $pdo;
}

// ==== HELPER SEDERHANA ====
function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function flash(string $key, ?string $value = null)
{
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    if ($value !== null) {
        $_SESSION['flash'][$key] = $value;
        return null;
    }
    $val = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $val;
}

// ==== PENGATURAN DARI HALAMAN ADMIN (disimpan di tabel settings) ====
function settings_table(): void
{
    static $ready = false;
    if ($ready) return;
    db()->exec("CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT NOT NULL DEFAULT '')");
    $ready = true;
}

function setting(string $key, string $default = ''): string
{
    settings_table();
    $stmt = db()->prepare("SELECT value FROM settings WHERE key = ?");
    $stmt->execute([$key]);
    $val = $stmt->fetchColumn();
    return $val === false ? $default : (string) $val;
}

function set_setting(string $key, string $value): void
{
    settings_table();
    db()->prepare("INSERT INTO settings (key, value) VALUES (?, ?)
                   ON CONFLICT(key) DO UPDATE SET value = excluded.value")->execute([$key, $value]);
}

function slugify(string $text): string
{
    $text = preg_replace('/[^\w\s-]/u', '', $text);
    $text = trim(preg_replace('/[\s_-]+/u', '_', $text), '_');
    return $text === '' ? 'file' : $text;
}
