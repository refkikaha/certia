<?php
/**
 * Set / ganti password halaman admin. HANYA bisa dijalankan dari terminal server:
 *   sudo -u www-data php /var/www/sertifikat-app/cli/set-admin-password.php
 *
 * Password tidak pernah disimpan di kode (repo ini public), hanya hash-nya
 * di database lokal server (data/database.sqlite, tidak ikut ke GitHub).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}
require __DIR__ . '/../config.php';

function ask(string $prompt): string
{
    echo $prompt;
    system('stty -echo 2>/dev/null');
    $val = trim((string) fgets(STDIN));
    system('stty echo 2>/dev/null');
    echo "\n";
    return $val;
}

$p1 = ask('Password admin baru (min. 8 karakter): ');
if (strlen($p1) < 8) {
    fwrite(STDERR, "Password terlalu pendek, minimal 8 karakter.\n");
    exit(1);
}
$p2 = ask('Ulangi password: ');
if ($p1 !== $p2) {
    fwrite(STDERR, "Password tidak sama.\n");
    exit(1);
}

set_setting('admin_password_hash', password_hash($p1, PASSWORD_DEFAULT));
echo "Password admin tersimpan. Buka /admin.php untuk login.\n";
