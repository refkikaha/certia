# 🎓 Generator Sertifikat Otomatis

Aplikasi standalone buat generate sertifikat massal: upload template (gambar atau Word),
upload data peserta dari Excel, sistem otomatis overlay/mail-merge nama ke tiap sertifikat,
rename file otomatis, lalu di-zip buat didownload.

Dibangun **tanpa Composer/dependency berat** — semua (baca Excel, mail-merge Word, generate PDF)
ditulis native PHP (GD, ZipArchive, SimpleXML) supaya gampang deploy ke server manapun tanpa
`composer install` yang butuh akses internet ke Packagist.

---

## Fitur

- Upload template **gambar** (PNG/JPG) — atur posisi teks visual dengan klik & drag langsung di preview
- Upload template **Word** (.docx) — pakai placeholder `{{nama}}`, `{{tanggal}}`, dll, otomatis terdeteksi
- Upload data dari **Excel (.xlsx)** — preview data + mapping kolom ke field sertifikat
- Auto-shrink font kalau nama peserta kepanjangan (khusus template gambar)
- Rename file output otomatis sesuai pola custom, misal `Sertifikat_{nomor}_{nama}.pdf`
- Semua hasil sertifikat di-zip jadi satu file buat didownload
- **Auto-cleanup**: file Excel mentah langsung dihapus setelah diproses; file hasil generate
  otomatis dihapus setelah masa retensi (default 7 hari) lewat cron job — biar storage server gak numpuk

---

## Kebutuhan Server

- PHP 8.1+ dengan ekstensi: `gd`, `sqlite3`, `zip`, `mbstring`, `xml`, `pdo_sqlite`
- **LibreOffice** (khusus kalau mau pakai template Word/.docx — dipakai buat convert docx→PDF):
  ```bash
  sudo apt install libreoffice-writer --no-install-recommends
  ```
  Kalau cuma mau pakai template gambar (PNG/JPG), LibreOffice **tidak wajib**.
- Web server: Apache (mod_php/php-fpm) atau Nginx + PHP-FPM
- Storage: sediakan minimal beberapa ratus MB free space (tergantung volume sertifikat, lihat bagian Storage & Retensi di bawah)

---

## Instalasi di LXC Container (Proxmox)

1. **Siapkan container** — Ubuntu/Debian, alokasikan minimal 1 vCPU, 512MB–1GB RAM (LibreOffice headless lumayan makan RAM pas convert).

2. **Install dependency:**
   ```bash
   sudo apt update
   sudo apt install -y php php-cli php-fpm php-gd php-sqlite3 php-zip php-mbstring php-xml \
                        nginx libreoffice-writer --no-install-recommends
   ```

3. **Copy project** ke `/var/www/sertifikat-app` (via scp, git clone, atau upload manual).

4. **Set permission** folder yang butuh ditulis PHP:
   ```bash
   cd /var/www/sertifikat-app
   sudo chown -R www-data:www-data data uploads generated
   sudo chmod -R 755 data uploads generated
   ```

5. **Inisialisasi database** (jalankan sekali saja):
   ```bash
   php database.php
   ```
   Atau akses `http://ip-server/database.php` sekali lewat browser, lalu boleh dihapus/diblok aksesnya kalau mau (opsional, gak masalah kalau dibiarkan karena aman dijalankan berkali-kali).

6. **Konfigurasi web server:**
   - **Nginx**: pakai contoh di `nginx.conf.example`, sesuaikan `server_name` dan path socket PHP-FPM.
   - **Apache**: pastikan `mod_rewrite` & `AllowOverride All` aktif di virtual host biar `.htaccess` di folder `data/`, `lib/`, `cron/`, `partials/`, `generated/`, `uploads/temp/` berfungsi memblokir akses langsung.

7. **Setup cron job pembersihan otomatis** (jalan tiap hari jam 2 pagi):
   ```bash
   sudo crontab -e -u www-data
   ```
   Tambahkan baris:
   ```
   0 2 * * * php /var/www/sertifikat-app/cron/cleanup.php >> /var/log/sertifikat-cleanup.log 2>&1
   ```

8. **Buka di browser**, `http://ip-server/index.php`, mulai upload template pertama.

9. **Tempel link-nya di SI Apps** — tinggal tambahin entry baru di admin panel SI Apps, arahkan ke URL container ini (misal `http://30.30.30.XX/`).

---

## Alur Pemakaian

1. **Upload Template** di halaman utama — pilih file PNG/JPG atau DOCX.
2. **Kalau gambar**: otomatis diarahkan ke editor visual. Klik di mana saja pada gambar buat nambah field teks (nama, jabatan, dll), isi detail (ukuran font, warna, perataan) di popup, lalu drag marker buat reposisi kalau perlu.
3. **Kalau Word**: pastikan placeholder `{{nama}}` dkk sudah ditulis manual di file docx-nya *sebelum* upload. Sistem otomatis mendeteksi & menampilkannya.
4. Klik **"Generate Sertifikat"**, upload file Excel (baris pertama = header kolom).
5. Cocokkan tiap field sertifikat dengan kolom Excel yang sesuai, atur pola nama file.
6. Klik **Generate** — sistem proses semua baris, hasilnya bisa didownload sebagai satu file ZIP.
7. Riwayat semua batch generate bisa dilihat di menu **"Riwayat Generate"**.

---

## Soal Storage & Resource Server (biar gak numpuk)

| Jenis file | Lokasi | Kebijakan |
|---|---|---|
| Template (PNG/JPG/DOCX) | `uploads/templates/` | Permanen, jumlahnya sedikit (dipakai berulang) |
| Excel mentah | `uploads/temp/` | **Dihapus otomatis** segera setelah generate selesai |
| PDF sertifikat + ZIP | `generated/` | **Dihapus otomatis oleh cron** setelah `RETENTION_DAYS_GENERATED` hari (default 7, ubah di `config.php`) |
| Data peserta & histori | `data/database.sqlite` | Permanen tapi ringan (cuma teks, bukan file) |

Riwayat generate (nama, jumlah baris, status) **tetap tersimpan selamanya** di database walau file fisiknya sudah dibersihkan cron — jadi kamu masih bisa lihat histori "pernah generate 200 sertifikat tanggal X", cuma file ZIP-nya udah gak bisa didownload ulang (harus generate ulang dari Excel yang sama kalau perlu).

Mau ubah masa retensi? Edit `RETENTION_DAYS_GENERATED` di `config.php`.

---

## Struktur Folder

```
sertifikat-app/
├── config.php              # konfigurasi + koneksi DB
├── database.php             # inisialisasi skema SQLite
├── index.php                 # dashboard daftar template
├── template_upload.php       # handler upload template
├── template_editor.php       # editor visual posisi teks (gambar)
├── template_docx_fields.php  # lihat placeholder terdeteksi (docx)
├── template_delete.php
├── api_field.php             # AJAX CRUD posisi field
├── excel_upload.php          # upload + preview + mapping kolom
├── generate.php              # proses generate massal
├── batch_list.php            # riwayat semua batch
├── batch_detail.php          # detail + tombol download
├── download.php              # handler download ZIP (aman dari path traversal)
├── lib/
│   ├── XlsxReader.php         # parser .xlsx native (tanpa PhpSpreadsheet)
│   ├── DocxMerge.php          # mail-merge placeholder {{}} (tanpa PhpWord)
│   ├── ImageCertificate.php   # overlay teks ke gambar pakai GD
│   ├── SimplePdf.php          # bungkus JPEG jadi PDF manual (tanpa TCPDF/FPDF)
│   └── DocxToPdf.php          # wrapper convert docx→pdf via LibreOffice headless
├── assets/
│   ├── css/style.css
│   ├── js/template-editor.js
│   └── fonts/                 # font TTF self-hosted (Playfair Display, Open Sans)
├── cron/cleanup.php          # script pembersih otomatis (dijadwalkan cron)
├── uploads/templates/         # file template tersimpan
├── uploads/temp/              # excel sementara (auto-dibersihkan)
├── generated/                 # PDF & ZIP hasil generate (auto-dibersihkan)
└── data/database.sqlite       # database
```

---

## Catatan Keamanan

- Folder `data/`, `lib/`, `cron/`, `partials/`, `uploads/temp/`, `generated/` diblokir dari akses langsung browser lewat `.htaccess` (Apache) / config Nginx — pastikan itu aktif di server produksi.
- `display_errors` di `config.php` masih `1` (nyala) buat memudahkan debugging awal — **ganti ke `0` sebelum dipakai serius**, biar pesan error PHP gak bocor ke publik.
- Validasi upload (ekstensi & ukuran file) sudah ada, tapi kalau server ini bisa diakses dari luar kampus, pertimbangkan tambah autentikasi admin sederhana (misal HTTP Basic Auth di Nginx/Apache) karena saat ini semua endpoint bisa diakses siapa saja yang tau URL-nya.

---

## Known Limitations

- Convert **DOCX → PDF butuh LibreOffice** ter-install di server (bukan murni PHP). Kalau server tanpa LibreOffice, cuma template gambar (PNG/JPG) yang bisa dipakai.
- `SimplePdf` cuma mendukung 1 gambar per halaman (pas buat kasus 1 sertifikat = 1 halaman). Bukan PDF generator umum.
- Mail-merge DOCX pakai regex buat "menyatukan" placeholder yang mungkin dipecah run oleh Word — sudah ditest jalan baik, tapi kalau placeholder ditulis dengan formatting super kompleks (misal tiap huruf beda warna), sebaiknya tulis ulang placeholder-nya polos dulu (tanpa formatting campuran) di dalam Word sebelum upload.

## Alur Deploy
Laptop → git push → server ~/deploy-certia.sh
