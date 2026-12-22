<?php
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/templates.php');
}

// Kalau file melebihi post_max_size, PHP mengosongkan $_POST & $_FILES sekaligus,
// jadi harus dicek lebih dulu supaya pesannya tidak menyesatkan ("nama kosong").
if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    flash('error', 'File terlalu besar untuk server (' . round(((int) $_SERVER['CONTENT_LENGTH']) / 1048576, 1)
        . ' MB, batas post_max_size server: ' . ini_get('post_max_size')
        . '). Kecilkan ukuran file atau naikkan batas upload PHP di server.');
    redirect('/templates.php');
}

$name = trim($_POST['name'] ?? '');
if ($name === '') {
    flash('error', 'Nama template gak boleh kosong.');
    redirect('/templates.php');
}

if (!isset($_FILES['template_file'])) {
    flash('error', 'File template belum dipilih.');
    redirect('/templates.php');
}

$uploadErrors = [
    UPLOAD_ERR_INI_SIZE   => 'File melebihi batas upload server (upload_max_filesize = ' . ini_get('upload_max_filesize') . '). Kecilkan ukuran file atau naikkan batas upload PHP di server.',
    UPLOAD_ERR_FORM_SIZE  => 'File melebihi batas ukuran form.',
    UPLOAD_ERR_PARTIAL    => 'File hanya terupload sebagian (koneksi terputus?), coba lagi.',
    UPLOAD_ERR_NO_FILE    => 'File template belum dipilih.',
    UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary upload di server tidak ada (cek upload_tmp_dir PHP).',
    UPLOAD_ERR_CANT_WRITE => 'Server gagal menulis file ke disk (cek permission / sisa storage).',
    UPLOAD_ERR_EXTENSION  => 'Upload dihentikan oleh ekstensi PHP di server.',
];
if ($_FILES['template_file']['error'] !== UPLOAD_ERR_OK) {
    flash('error', $uploadErrors[$_FILES['template_file']['error']] ?? 'Upload file gagal (kode ' . $_FILES['template_file']['error'] . ').');
    redirect('/templates.php');
}

$file = $_FILES['template_file'];
if ($file['size'] > MAX_TEMPLATE_SIZE) {
    flash('error', 'Ukuran file terlalu besar (maks ' . (MAX_TEMPLATE_SIZE / 1024 / 1024) . ' MB).');
    redirect('/templates.php');
}

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$isImage = in_array($ext, ALLOWED_IMAGE_EXT, true);
$isPdf = in_array($ext, ALLOWED_PDF_EXT, true);
$isDocx = in_array($ext, ALLOWED_DOCX_EXT, true);

if (!$isImage && !$isPdf && !$isDocx) {
    flash('error', 'Format file harus PNG, JPG, PDF, atau DOCX.');
    redirect('/templates.php');
}

$type = ($isImage || $isPdf) ? 'image' : 'docx';
$safeName = slugify(pathinfo($file['name'], PATHINFO_FILENAME));

if ($isPdf) {
    // PDF disimpan sementara, lalu halaman pertamanya di-convert jadi PNG
    // dan itu yang jadi template final (diperlakukan sama seperti upload gambar biasa).
    $tempPdfPath = UPLOAD_TEMP_DIR . '/' . uniqid('pdf_') . '.pdf';
    if (!move_uploaded_file($file['tmp_name'], $tempPdfPath)) {
        flash('error', 'Gagal menyimpan file PDF ke server.');
        redirect('/templates.php');
    }

    $storedFilename = uniqid('tpl_') . '_' . $safeName . '.png';
    $destPath = UPLOAD_TEMPLATE_DIR . '/' . $storedFilename;

    try {
        PdfToImage::convertFirstPage($tempPdfPath, $destPath);
    } catch (Throwable $ex) {
        @unlink($tempPdfPath);
        flash('error', 'Gagal mengonversi PDF: ' . $ex->getMessage());
        redirect('/templates.php');
    }

    @unlink($tempPdfPath); // PDF sumber gak perlu disimpan, cukup hasil PNG-nya
    $ext = 'png'; // dari titik ini diperlakukan sepenuhnya sebagai template gambar
} else {
    $storedFilename = uniqid('tpl_') . '_' . $safeName . '.' . $ext;
    $destPath = UPLOAD_TEMPLATE_DIR . '/' . $storedFilename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        flash('error', 'Gagal menyimpan file template ke server. Cek permission folder uploads/templates (harus bisa ditulis www-data) dan sisa storage.');
        redirect('/templates.php');
    }
}

$imgWidth = null;
$imgHeight = null;
if ($isImage || $isPdf) {
    $info = getimagesize($destPath);
    if ($info === false) {
        unlink($destPath);
        flash('error', 'File gambar tidak valid atau corrupt.');
        redirect('/templates.php');
    }
    [$imgWidth, $imgHeight] = $info;
}

$stmt = db()->prepare(
    "INSERT INTO templates (name, type, file_path, image_width, image_height) VALUES (?, ?, ?, ?, ?)"
);
$stmt->execute([$name, $type, 'uploads/templates/' . $storedFilename, $imgWidth, $imgHeight]);
$templateId = db()->lastInsertId();

if ($isDocx) {
    // Deteksi placeholder otomatis, kasih tau user di halaman berikutnya
    try {
        $placeholders = DocxMerge::findPlaceholders($destPath);
        if (empty($placeholders)) {
            flash('error', 'Template Word berhasil diupload, tapi tidak ditemukan placeholder {{...}} di dalamnya. Edit dokumennya dulu ya bro, tambahkan misal {{nama}}.');
        } else {
            flash('ok', 'Template Word berhasil diupload. Placeholder ditemukan: ' . implode(', ', $placeholders));
        }
    } catch (Throwable $ex) {
        flash('error', 'Template diupload tapi gagal dibaca: ' . $ex->getMessage());
    }
    redirect('/templates.php');
}

// Kalau gambar, langsung arahkan ke editor posisi teks
redirect('/template_editor.php?id=' . $templateId);
