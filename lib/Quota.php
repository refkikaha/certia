<?php
/**
 * Limit harian per IP untuk mencegah spam generate.
 *
 * Yang disimpan cuma: IP, tanggal, dan JUMLAH sertifikat (bukan data peserta).
 * Record lebih dari 2 hari dihapus otomatis oleh cron/cleanup.php.
 *
 * IP diambil dari REMOTE_ADDR. Karena aplikasi ini di belakang reverse proxy,
 * nginx harus diset real_ip (lihat nginx.conf.example), kalau tidak semua user
 * akan terbaca sebagai IP reverse proxy dan berbagi satu kuota.
 */
class Quota
{
    private static bool $ready = false;

    /** Buat tabel otomatis kalau belum ada (jadi gak wajib jalankan database.php dulu). */
    private static function ensureTable(): void
    {
        if (self::$ready) return;
        db()->exec("
            CREATE TABLE IF NOT EXISTS daily_usage (
                ip TEXT NOT NULL,
                day TEXT NOT NULL,
                count INTEGER NOT NULL DEFAULT 0,
                PRIMARY KEY (ip, day)
            )
        ");
        self::$ready = true;
    }

    public static function clientIp(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    private static function today(): string
    {
        return date('Y-m-d'); // ikut timezone di config.php (WITA)
    }

    public static function isUnlimited(?string $ip = null): bool
    {
        $ip = $ip ?? self::clientIp();
        return DAILY_LIMIT_PER_IP <= 0 || in_array($ip, QUOTA_WHITELIST_IPS, true);
    }

    public static function used(?string $ip = null): int
    {
        self::ensureTable();
        $stmt = db()->prepare("SELECT count FROM daily_usage WHERE ip = ? AND day = ?");
        $stmt->execute([$ip ?? self::clientIp(), self::today()]);
        return (int) ($stmt->fetchColumn() ?: 0);
    }

    /** Sisa kuota hari ini. null = tanpa batas. */
    public static function remaining(?string $ip = null): ?int
    {
        $ip = $ip ?? self::clientIp();
        if (self::isUnlimited($ip)) return null;
        return max(0, DAILY_LIMIT_PER_IP - self::used($ip));
    }

    /**
     * Pesan kuota sebanyak $n sebelum generate dimulai.
     * Dicek & ditambah dalam satu transaksi, supaya request paralel gak bisa nembus limit.
     */
    public static function reserve(int $n, ?string $ip = null): bool
    {
        $ip = $ip ?? self::clientIp();
        if (self::isUnlimited($ip)) return true;

        self::ensureTable();
        $pdo = db();
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $stmt = $pdo->prepare("SELECT count FROM daily_usage WHERE ip = ? AND day = ?");
            $stmt->execute([$ip, self::today()]);
            $used = (int) ($stmt->fetchColumn() ?: 0);

            if ($used + $n > DAILY_LIMIT_PER_IP) {
                $pdo->exec('ROLLBACK');
                return false;
            }

            $pdo->prepare("
                INSERT INTO daily_usage (ip, day, count) VALUES (?, ?, ?)
                ON CONFLICT(ip, day) DO UPDATE SET count = count + excluded.count
            ")->execute([$ip, self::today(), $n]);
            $pdo->exec('COMMIT');
            return true;
        } catch (Throwable $ex) {
            $pdo->exec('ROLLBACK');
            throw $ex;
        }
    }

    /** Kembalikan kuota untuk baris yang gagal diproses (biar gak "kepotong" percuma). */
    public static function refund(int $n, ?string $ip = null): void
    {
        $ip = $ip ?? self::clientIp();
        if ($n <= 0 || self::isUnlimited($ip)) return;
        self::ensureTable();
        db()->prepare("UPDATE daily_usage SET count = MAX(0, count - ?) WHERE ip = ? AND day = ?")
            ->execute([$n, $ip, self::today()]);
    }

    /** Hapus catatan lama (dipanggil cron). Return jumlah baris yang dihapus. */
    public static function purgeOld(int $keepDays = 2): int
    {
        self::ensureTable();
        $cutoff = date('Y-m-d', strtotime("-{$keepDays} days"));
        $stmt = db()->prepare("DELETE FROM daily_usage WHERE day < ?");
        $stmt->execute([$cutoff]);
        return $stmt->rowCount();
    }
}
