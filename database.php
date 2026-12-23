<?php
/**
 * Jalankan file ini sekali via browser (atau CLI) untuk membuat skema database.
 * Aman dijalankan berkali-kali (pakai CREATE TABLE IF NOT EXISTS).
 */
require __DIR__ . '/config.php';

$pdo = db();

$pdo->exec("
CREATE TABLE IF NOT EXISTS templates (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    type TEXT NOT NULL CHECK(type IN ('image','docx')),
    file_path TEXT NOT NULL,
    image_width INTEGER,
    image_height INTEGER,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP
);
");

$pdo->exec("
CREATE TABLE IF NOT EXISTS template_fields (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    template_id INTEGER NOT NULL REFERENCES templates(id) ON DELETE CASCADE,
    field_key TEXT NOT NULL,       -- nama placeholder, misal: nama, tanggal, nomor
    pos_x REAL NOT NULL DEFAULT 0, -- persentase 0-100 dari lebar gambar
    pos_y REAL NOT NULL DEFAULT 0, -- persentase 0-100 dari tinggi gambar
    font_size INTEGER NOT NULL DEFAULT 32,
    font_color TEXT NOT NULL DEFAULT '#000000',
    font_family TEXT NOT NULL DEFAULT 'playfair', -- key dari FONT_CATALOG di config.php
    align TEXT NOT NULL DEFAULT 'center' CHECK(align IN ('left','center','right')),
    max_width REAL NOT NULL DEFAULT 80 -- persentase lebar maksimum teks sebelum di-shrink
);
");

$pdo->exec("
CREATE TABLE IF NOT EXISTS batches (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    template_id INTEGER NOT NULL REFERENCES templates(id),
    original_excel_name TEXT,
    filename_pattern TEXT DEFAULT 'Sertifikat_{nomor}_{nama}',
    status TEXT NOT NULL DEFAULT 'draft', -- draft, processing, done, failed
    zip_path TEXT,
    total_rows INTEGER DEFAULT 0,
    created_at TEXT DEFAULT CURRENT_TIMESTAMP
);
");

$pdo->exec("
CREATE TABLE IF NOT EXISTS batch_rows (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    batch_id INTEGER NOT NULL REFERENCES batches(id) ON DELETE CASCADE,
    row_index INTEGER NOT NULL,
    data_json TEXT NOT NULL,
    output_file TEXT,
    status TEXT NOT NULL DEFAULT 'pending' -- pending, done, failed
);
");

// Tabel statistik ringan: cuma nyimpen ANGKA total (bukan nama/data pribadi),
// jadi tetap bisa nampilin "Total Sertifikat Digenerate" di halaman Beranda
// walau riwayat detail (nama, NIM, dll) udah dihapus otomatis lewat retensi.
$pdo->exec("
CREATE TABLE IF NOT EXISTS stats (
    key TEXT PRIMARY KEY,
    value INTEGER NOT NULL DEFAULT 0
);
");
$pdo->exec("INSERT OR IGNORE INTO stats (key, value) VALUES ('total_generated', 0);");
$pdo->exec("INSERT OR IGNORE INTO stats (key, value) VALUES ('total_batches', 0);");

// Kuota harian per IP (anti-spam). Cuma IP + tanggal + jumlah; dihapus cron setelah 2 hari.
$pdo->exec("
CREATE TABLE IF NOT EXISTS daily_usage (
    ip TEXT NOT NULL,
    day TEXT NOT NULL,
    count INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (ip, day)
);
");

// Pengaturan dari halaman admin (nama & link pembuat di footer, hash password admin).
$pdo->exec("CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT NOT NULL DEFAULT '');");

// Migrasi untuk database lama: tambah kolom font_family kalau belum ada.
// Default 'playfair' = font yang sebelumnya dipakai untuk semua field, jadi
// template lama tampilannya tidak berubah.
$cols = array_column($pdo->query("PRAGMA table_info(template_fields)")->fetchAll(PDO::FETCH_ASSOC), 'name');
if (!in_array('font_family', $cols, true)) {
    $pdo->exec("ALTER TABLE template_fields ADD COLUMN font_family TEXT NOT NULL DEFAULT 'playfair'");
    echo "Migrasi: kolom font_family ditambahkan ke template_fields\n";
}

echo "Database siap di: " . DB_PATH . "\n";
