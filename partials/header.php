<?php
/** @var string $pageTitle */
$flashOk = flash('ok');
$flashError = flash('error');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle ?? APP_NAME) ?> — <?= APP_NAME ?></title>
<link rel="stylesheet" href="/assets/css/style.css?v=<?= filemtime(BASE_DIR . '/assets/css/style.css') ?>">
</head>
<body>
<header class="topbar">
    <h1>🎓 <?= APP_NAME ?></h1>
    <nav>
        <a href="/index.php">Beranda</a>
        <a href="/templates.php">Template</a>
        <a href="/batch_list.php">Riwayat Generate</a>
        <a href="/panduan.php">📖 Panduan</a>
    </nav>
</header>
<div class="wrap">
<?php if ($flashOk): ?>
    <div class="flash flash-ok"><?= e($flashOk) ?></div>
<?php endif; ?>
<?php if ($flashError): ?>
    <div class="flash flash-error"><?= e($flashError) ?></div>
<?php endif; ?>
