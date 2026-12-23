<?php
require __DIR__ . '/config.php';

// Ambil data status beneran dari database, bukan angka statis.
// "Total Digenerate" & "Batch Diproses" pakai counter statistik ringan (tabel stats),
// BUKAN dihitung langsung dari batch_rows/batches — soalnya record itu sengaja
// dihapus permanen setelah lewat masa retensi (demi privasi data peserta),
// jadi kalau dihitung langsung, angkanya bakal turun/reset padahal seharusnya kumulatif.
$totalTemplates = (int) db()->query("SELECT COUNT(*) c FROM templates")->fetch()['c'];
$totalGenerated = (int) (db()->query("SELECT value FROM stats WHERE key = 'total_generated'")->fetch()['value'] ?? 0);
$totalBatches = (int) (db()->query("SELECT value FROM stats WHERE key = 'total_batches'")->fetch()['value'] ?? 0);
$libreOfficeOk = DocxToPdf::isAvailable();

$pageTitle = 'Beranda';
$flashOk = flash('ok');
$flashError = flash('error');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= APP_NAME ?></title>
<link rel="stylesheet" href="/assets/css/style.css?v=<?= filemtime(BASE_DIR . '/assets/css/style.css') ?>">
</head>
<body>
<div class="wrap">

<header class="landing-header">
    <div class="brand">
        <div class="brand-icon">🎓</div>
        <div class="brand-name">SERTIFIKAT HUB</div>
    </div>
    <a href="/panduan.php" class="btn btn-sm">📖 PANDUAN</a>
</header>

<?php if ($flashOk): ?><div class="flash flash-ok"><?= e($flashOk) ?></div><?php endif; ?>
<?php if ($flashError): ?><div class="flash flash-error"><?= e($flashError) ?></div><?php endif; ?>

<div class="traffic-badge">
    <span class="traffic-dots">
        <span class="traffic-dot red"></span>
        <span class="traffic-dot yellow"></span>
        <span class="traffic-dot green"></span>
    </span>
    SYS : HOME PORTAL
</div>

<div class="hero-grid">
    <div>
        <h1 class="hero-title">SERTIFIKAT DIGENERATE <mark>OTOMATIS</mark>, LANGSUNG JADI PDF.</h1>
        <p class="hero-desc">
            Upload desain sertifikat sekali, upload data peserta dari Excel, sistem langsung generate
            dan rename semua sertifikat sekaligus — tinggal download dalam satu file ZIP.
        </p>
        <a href="/templates.php" class="btn-cta">MASUK TEMPLATE SERTIFIKAT →</a>
    </div>

    <div class="status-panel">
        <div class="status-panel-head">&gt; STATUS SISTEM</div>
        <div class="status-row">
            <span class="status-label">TEMPLATE TERSIMPAN</span>
            <span class="status-value">
                <span class="status-dot" style="background:<?= $totalTemplates > 0 ? '#27C93F' : '#999' ?>;"></span>
                <?= $totalTemplates ?> TEMPLATE
            </span>
        </div>
        <div class="status-row">
            <span class="status-label">TOTAL DIGENERATE</span>
            <span class="status-value"><?= number_format($totalGenerated, 0, ',', '.') ?> SERTIFIKAT</span>
        </div>
        <div class="status-row">
            <span class="status-label">KONVERSI WORD (.DOCX)</span>
            <span class="status-value">
                <span class="status-dot" style="background:<?= $libreOfficeOk ? '#27C93F' : '#FF5F56' ?>;"></span>
                <?= $libreOfficeOk ? 'AKTIF' : 'TIDAK AKTIF' ?>
            </span>
        </div>
        <div class="status-row">
            <span class="status-label">RETENSI FILE HASIL</span>
            <span class="status-value"><?= RETENTION_DAYS_GENERATED ?> HARI</span>
        </div>
        <div class="status-row">
            <span class="status-label">UNTUK</span>
            <span class="status-value">MHS · DOSEN · STAFF</span>
        </div>
    </div>
</div>

<div class="section-label">&gt; CARA KERJA</div>
<div class="cara-kerja-grid">
    <div class="cara-kerja-item">
        <div class="cara-kerja-num">01</div>
        <div class="cara-kerja-title">Upload Template</div>
        <div class="cara-kerja-desc">Upload desain sertifikat (gambar, PDF, atau Word), atur posisi teks sekali saja.</div>
    </div>
    <div class="cara-kerja-item">
        <div class="cara-kerja-num">02</div>
        <div class="cara-kerja-title">Cocokkan Data Excel</div>
        <div class="cara-kerja-desc">Upload data peserta, cocokkan kolom Excel dengan field di template.</div>
    </div>
    <div class="cara-kerja-item">
        <div class="cara-kerja-num">03</div>
        <div class="cara-kerja-title">Download Sertifikat</div>
        <div class="cara-kerja-desc">Semua sertifikat otomatis diberi nama file dan dibungkus jadi satu ZIP siap download.</div>
    </div>
</div>

<div style="display:flex; gap:20px; justify-content:center; margin-bottom:40px; flex-wrap:wrap;">
    <a href="/templates.php" class="btn">📂 Lihat Semua Template</a>
    <a href="/batch_list.php" class="btn">🕘 Riwayat Generate</a>
</div>

<div class="landing-footer">
    STATUS: ONLINE &nbsp;·&nbsp; <?= $totalTemplates ?> TEMPLATE TERSEDIA &nbsp;·&nbsp; <?= $totalBatches ?> BATCH DIPROSES &nbsp;|&nbsp; Generator Sertifikat — IKES Suaka Insan
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
