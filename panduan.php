<?php
require __DIR__ . '/config.php';

$pageTitle = 'Panduan Penggunaan';
require __DIR__ . '/partials/header.php';
?>

<h2>📖 Panduan Penggunaan</h2>
<p class="helper-text">Panduan singkat cara pakai aplikasi ini dari awal sampai sertifikat jadi.</p>

<div class="steps">
    <div class="step">1. Template</div>
    <div class="step">2. Excel</div>
    <div class="step">3. Cocokkan Data</div>
    <div class="step">4. Generate</div>
    <div class="step">5. Download</div>
</div>

<div class="card">
    <h3>1️⃣ Siapkan & Upload Desain Sertifikat</h3>
    <p>Ada 3 pilihan format desain:</p>
    <ul>
        <li><strong>Gambar (PNG/JPG)</strong> — desain statis biasa, posisi nama nanti diatur langsung dengan klik di aplikasi.</li>
        <li><strong>PDF</strong> — sama seperti gambar, tapi diupload dalam format PDF. Sistem otomatis mengonversi halaman pertamanya jadi gambar, lalu posisi teks diatur visual seperti biasa.</li>
        <li><strong>Word (.docx)</strong> — desain dibuat di Microsoft Word, dengan tulisan khusus (disebut <em>placeholder</em>) di tempat yang mau diisi otomatis, contoh: <code>{{nama}}</code>, <code>{{jabatan}}</code>, <code>{{tanggal}}</code>.</li>
    </ul>
    <p class="helper-text">⚠️ Kalau desainnya dari file <code>.doc</code> lama, buka dulu di Word/LibreOffice lalu <em>Save As</em> ke format <code>.docx</code> — jangan cuma ganti nama ekstensi filenya.</p>
    <p>Buka menu <strong>Template</strong>, isi nama template, upload file-nya, klik <strong>Upload Template</strong>.</p>
</div>

<div class="card">
    <h3>2️⃣ Atur Posisi Teks (khusus desain Gambar/PDF)</h3>
    <p>Setelah upload gambar atau PDF, otomatis masuk ke halaman pengaturan posisi:</p>
    <ul>
        <li>Klik di titik pada gambar tempat nama/jabatan/tanggal seharusnya muncul.</li>
        <li>Isi nama field (contoh: <code>nama</code>), pilih <strong>jenis font</strong> (ada pratinjau langsung), ukuran & warna teks, lalu klik Simpan. Tiap field boleh beda font, misalnya nama pakai tulisan tangan dan jabatan pakai huruf formal.</li>
        <li>Kalau posisinya kurang pas, tinggal <strong>geser (drag)</strong> kotak label yang muncul di gambar.</li>
        <li>Ulangi untuk semua bagian yang perlu diisi otomatis (nama, jabatan, dll).</li>
    </ul>
    <p class="helper-text">Kalau desainnya Word (.docx), langkah ini dilewati — sistem otomatis mendeteksi placeholder <code>{{...}}</code> yang sudah kamu tulis di dokumen Word-nya.</p>
</div>

<div class="card">
    <h3>3️⃣ Siapkan & Upload Data Excel</h3>
    <p>Buat file Excel (.xlsx) dengan aturan sederhana:</p>
    <ul>
        <li><strong>Baris pertama</strong> = nama kolom (header), contoh: <code>NAMA</code>, <code>JABATAN</code>, <code>NIM</code>.</li>
        <li><strong>Baris berikutnya</strong> = data 1 orang per baris. Tiap baris nanti jadi 1 sertifikat.</li>
        <li>Nama kolom Excel <strong>bebas</strong>, tidak harus sama persis dengan nama field di template — nanti dicocokkan manual di langkah berikutnya.</li>
        <li>Maksimal <strong><?= MAX_ROWS_PER_BATCH ?> baris</strong> per file Excel. Kalau pesertanya lebih banyak, pecah jadi beberapa file dan generate bergantian.</li>
    </ul>
    <?php if (DAILY_LIMIT_PER_IP > 0): ?>
    <p class="helper-text">🔒 Untuk mencegah penyalahgunaan, setiap perangkat dibatasi <strong><?= DAILY_LIMIT_PER_IP ?> sertifikat per hari</strong> (reset jam 00:00 WITA). Sisa kuota terlihat di halaman upload Excel. Baris yang gagal diproses tidak mengurangi kuota.</p>
    <?php endif; ?>
    <p>Klik <strong>Generate Sertifikat</strong> pada template yang mau dipakai, lalu upload file Excel-nya.</p>
</div>

<div class="card">
    <h3>4️⃣ Cocokkan Kolom & Generate</h3>
    <p>Setelah Excel diupload, akan muncul daftar preview data dan form untuk mencocokkan:</p>
    <blockquote style="border-left:4px solid var(--accent); margin:12px 0; padding-left:14px; color:#333;">
        Field <code>{{nama}}</code> diisi dari kolom Excel: <strong>[pilih "NAMA"]</strong>
    </blockquote>
    <p>Atur juga <strong>pola nama file</strong> hasil sertifikat, contoh: <code>Sertifikat_{nomor}_{nama}</code> akan menghasilkan nama file seperti <code>Sertifikat_001_Budi_Santoso.pdf</code>.</p>
    <p>Klik tombol <strong>🚀 Generate</strong> — tunggu sampai prosesnya selesai (untuk data banyak, bisa makan waktu beberapa menit).</p>
</div>

<div class="card">
    <h3>5️⃣ Download Hasil</h3>
    <p>Setelah generate selesai, akan muncul halaman hasil dengan tombol <strong>⬇ Download ZIP</strong> berisi semua sertifikat dalam format PDF, sudah diberi nama otomatis sesuai pola yang diatur.</p>
    <p class="helper-text">⏳ File hasil generate disimpan di server selama <strong>7 hari</strong>, setelah itu otomatis dihapus untuk menghemat penyimpanan server. Download sesegera mungkin setelah generate selesai.</p>
</div>

<div class="card" style="background:#FFF8E8;">
    <h3>❓ Masalah Umum</h3>
    <p><strong>"Gagal membuka file docx"</strong> — biasanya karena file aslinya format <code>.doc</code> lama yang cuma di-rename jadi <code>.docx</code>. Buka & simpan ulang lewat Word/LibreOffice ke format .docx yang benar.</p>
    <p><strong>"Tidak ditemukan placeholder"</strong> — pastikan sudah menulis <code>{{nama_field}}</code> (tanpa spasi di dalam kurung kurawal) langsung di dalam dokumen Word sebelum diupload.</p>
    <p><strong>Nama peserta kepotong/keluar dari area di sertifikat gambar/PDF</strong> — buka lagi menu "Atur Posisi Teks", perbesar nilai "Lebar Maksimum Teks" atau kecilkan ukuran font-nya.</p>
    <p><strong>"Kuota harian tidak cukup"</strong> — batas sertifikat per hari untuk perangkat ini sudah hampir habis. Tunggu reset jam 00:00 WITA, atau hubungi admin IT kalau butuh generate dalam jumlah sangat besar.</p>
    <p><strong>File ZIP sudah tidak bisa didownload</strong> — kemungkinan sudah lewat 7 hari (lihat catatan retensi di atas). Generate ulang dari file Excel yang sama.</p>
</div>

<a href="/templates.php" class="btn btn-accent">← Mulai Upload Template</a>

<?php require __DIR__ . '/partials/footer.php'; ?>
