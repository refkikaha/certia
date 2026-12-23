# 🎓 Certia — Generator Sertifikat Massal

Aplikasi web sederhana untuk membuat sertifikat dalam jumlah banyak sekaligus:
upload desain sertifikat, upload daftar peserta dari Excel, lalu aplikasi membuat satu PDF
per peserta, memberi nama file otomatis, dan membungkus semuanya jadi satu ZIP.

Ditulis dengan **PHP murni tanpa Composer**. Baca Excel, mail-merge Word, dan pembuatan PDF
semuanya memakai ekstensi bawaan PHP (GD, ZipArchive, SimpleXML), jadi mudah dipasang di
server mana pun tanpa koneksi ke Packagist.

Dibuat untuk kebutuhan internal Kampus, dan dibagikan terbuka dengan lisensi MIT.

---

## Fitur

- **Template gambar atau PDF** (PNG/JPG/PDF): atur posisi teks langsung di preview dengan klik & drag,
  pilih font (13 pilihan: serif, sans-serif, script), ukuran, warna, dan perataan.
  Ukuran font otomatis mengecil kalau nama terlalu panjang.
- **Template Word** (.docx): tulis placeholder seperti `{{NAMA}}` atau `{{NIM}}` di dokumen,
  aplikasi mendeteksinya otomatis lalu mengonversi hasilnya ke PDF.
- **Data dari Excel** (.xlsx): preview data, lalu cocokkan kolom Excel dengan field sertifikat.
- **Nama file otomatis** dari pola, misalnya `Sertifikat_{nomor}_{NAMA}.pdf`.
- **Hasil dalam satu ZIP** untuk didownload.
- **Privasi data peserta**: file Excel langsung dihapus setelah diproses, dan hasil generate
  (PDF, ZIP, serta data nama/NIM di database) dihapus permanen setelah 7 hari.
- **Anti-spam**: batas baris per file Excel dan batas sertifikat per IP per hari.
- **Tanpa login**, sengaja dibuat terbuka. Semua pengguna melihat daftar template dan
  riwayat yang sama.

---

## Kebutuhan Server

- PHP 8.1+ dengan ekstensi `gd`, `pdo_sqlite`, `sqlite3`, `zip`, `mbstring`, `xml`
- Nginx + PHP-FPM, atau Apache
- `poppler-utils` (untuk template PDF) dan `libreoffice-writer` (untuk template Word).
  Keduanya opsional: tanpa itu, template PNG/JPG tetap bisa dipakai.

---

## Instalasi (Ubuntu/Debian)

1. **Install paket:**
   ```bash
   sudo apt update
   sudo apt install -y nginx php-fpm php-cli php-gd php-sqlite3 php-zip php-mbstring php-xml \
                       poppler-utils git
   sudo apt install -y libreoffice-writer --no-install-recommends   # kalau butuh template Word
   ```

2. **Ambil kode:**
   ```bash
   sudo git clone https://github.com/refkikaha/certia.git /var/www/sertifikat-app
   sudo chown -R www-data:www-data /var/www/sertifikat-app
   ```

3. **Buat database:**
   ```bash
   sudo -u www-data php /var/www/sertifikat-app/database.php
   ```
   Aman dijalankan berulang kali; perintah yang sama juga menjalankan migrasi setelah update.

4. **Konfigurasi Nginx:** salin `nginx.conf.example` ke `/etc/nginx/sites-available/`,
   sesuaikan `server_name` dan socket PHP-FPM, lalu aktifkan.
   File contoh itu sudah memblokir akses langsung ke folder `data/`, `lib/`, `cron/`,
   `partials/`, `uploads/temp/`, dan `generated/`.
   Kalau aplikasi berada di belakang reverse proxy, ganti IP pada `set_real_ip_from`
   dengan IP proxy-mu supaya limit harian membaca IP pengunjung yang benar.

5. **Naikkan batas upload PHP** (default PHP hanya 2 MB):
   ```bash
   echo -e "upload_max_filesize = 20M\npost_max_size = 25M" | sudo tee /etc/php/8.3/fpm/conf.d/99-sertifikat.ini
   sudo systemctl restart php8.3-fpm
   ```

6. **Pasang cron pembersihan** (setiap hari jam 2 pagi):
   ```bash
   sudo crontab -e -u www-data
   ```
   ```
   0 2 * * * php /var/www/sertifikat-app/cron/cleanup.php >> /var/log/sertifikat-cleanup.log 2>&1
   ```

7. Buka aplikasi di browser dan upload template pertama.

8. **(Opsional) Buat password halaman admin**, untuk mengatur nama dan link "Dibuat oleh" di footer:
   ```bash
   sudo -u www-data php /var/www/sertifikat-app/cli/set-admin-password.php
   ```
   Lalu buka `/admin.php`. Password hanya disimpan sebagai hash di database server, tidak di kode.

**Update ke versi terbaru:** `git pull` di folder aplikasi, lalu jalankan lagi langkah 3.

---

## Pengaturan

Semua pengaturan ada di `config.php`:

| Konstanta | Default | Fungsi |
|---|---|---|
| `RETENTION_DAYS_GENERATED` | `7` | Berapa hari hasil generate dan data peserta disimpan |
| `MAX_TEMPLATE_SIZE` | 10 MB | Ukuran maksimal file template |
| `MAX_EXCEL_SIZE` | 5 MB | Ukuran maksimal file Excel |
| `MAX_ROWS_PER_BATCH` | `1000` | Baris maksimal per file Excel |
| `DAILY_LIMIT_PER_IP` | `3000` | Sertifikat maksimal per IP per hari (`0` = tanpa batas) |
| `QUOTA_WHITELIST_IPS` | `[]` | Daftar IP yang bebas limit harian |
| `FONT_CATALOG` | 13 font | Daftar font yang bisa dipilih di editor |

---

## Data yang Disimpan

| Data | Lokasi | Kapan dihapus |
|---|---|---|
| File template | `uploads/templates/` | Saat template dihapus pengguna |
| File Excel peserta | `uploads/temp/` | Segera setelah generate selesai (cadangan: cron, 2 jam) |
| PDF + ZIP hasil generate | `generated/` | Otomatis setelah 7 hari, atau saat templatenya dihapus |
| Data peserta per batch (nama, NIM, dll.) | `data/database.sqlite` | Ikut dihapus bersama hasil generate |
| Kuota harian (IP + jumlah) | `data/database.sqlite` | Otomatis setelah 2 hari |
| Statistik total (angka saja) | `data/database.sqlite` | Tidak dihapus, tanpa data pribadi |

Database, file template, file Excel, dan hasil generate tidak ikut masuk repository (lihat `.gitignore`).

---

## Struktur Folder

```
├── index.php                 # beranda
├── templates.php             # daftar & upload template
├── template_upload.php       # handler upload (PNG/JPG/PDF/DOCX)
├── template_editor.php       # editor posisi teks (gambar/PDF)
├── template_docx_fields.php  # placeholder terdeteksi (Word)
├── template_delete.php
├── api_field.php             # AJAX simpan posisi field
├── excel_upload.php          # upload, preview & mapping kolom Excel
├── generate.php              # proses generate massal
├── batch_list.php            # riwayat generate
├── batch_detail.php          # detail batch & tombol download
├── download.php              # download ZIP
├── panduan.php               # panduan penggunaan di dalam aplikasi
├── config.php                # pengaturan
├── database.php              # skema & migrasi SQLite
├── lib/
│   ├── XlsxReader.php        # baca .xlsx tanpa PhpSpreadsheet
│   ├── DocxMerge.php         # mail-merge {{placeholder}} tanpa PhpWord
│   ├── DocxToPdf.php         # konversi docx → PDF via LibreOffice headless
│   ├── PdfToImage.php        # konversi template PDF → PNG via pdftoppm
│   ├── ImageCertificate.php  # tulis teks ke gambar dengan GD
│   ├── SimplePdf.php         # bungkus JPEG jadi PDF tanpa library
│   └── Quota.php             # limit harian per IP
├── cron/cleanup.php          # pembersihan otomatis
├── partials/                 # header & footer
├── assets/                   # CSS, JS, font
└── nginx.conf.example
```

---

## Keterbatasan

- Template Word butuh LibreOffice di server, dan konversinya lebih lambat dibanding template gambar.
- `SimplePdf` hanya membuat PDF satu halaman berisi satu gambar, sesuai kebutuhan sertifikat.
- Kalau placeholder di Word ditulis dengan format campuran (misalnya tiap huruf beda warna),
  tulis ulang placeholder itu tanpa format sebelum upload.
- Tidak ada akun pengguna. Kalau aplikasi dibuka ke internet, siapa pun bisa melihat riwayat
  generate selama masa retensi.

---

## Lisensi

Kode aplikasi dirilis dengan [lisensi MIT](LICENSE): boleh dipakai, diubah, dan disebarkan
untuk keperluan apa pun, asalkan pemberitahuan hak cipta dan lisensi tetap disertakan.

Font di `assets/fonts/` memakai lisensi masing-masing (SIL Open Font License 1.1),
lihat [assets/fonts/README.md](assets/fonts/README.md).
