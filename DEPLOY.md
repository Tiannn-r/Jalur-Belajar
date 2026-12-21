# Panduan Deployment JalurBelajar ke cPanel (PHP 8.4)

Panduan langkah demi langkah untuk pemula dalam memasang aplikasi **JalurBelajar** (Laravel + Tailwind + Alpine.js + Web Push PWA) ke shared hosting **cPanel** dengan aman.

---

## 1. Persiapan di Laptop (Sebelum Unggah)

1. **Build aset frontend produksi** (karena shared hosting cPanel biasanya tidak menjalankan Node/Vite):
   ```powershell
   npm run build
   ```
   Pastikan folder `public/build/` berisi `manifest.json` dan file `.css`/`.js` terbaru.
2. **Pasang dependensi PHP produksi (opsional saat mengemas zip deploy):**
   ```powershell
   composer install --no-dev --optimize-autoloader
   ```
   *(Jika Anda tetap memakai `vendor/` lokal, pastikan tidak mengunggah `.env` lokal atau file debug.)*
3. **Daftar File yang WAJIB Diunggah:**
   - Folder `app/`, `bootstrap/` (tanpa file `bootstrap/cache/*.php`), `config/`, `database/`, `public/` (termasuk `public/build/`, `public/sw.js`, `public/manifest.webmanifest`), `resources/`, `routes/`, `storage/` (folder kosong dengan subfoldernya, tanpa file log lokal), `vendor/`.
   - File `artisan`, `composer.json`, `composer.lock`.
4. **Daftar File yang TIDAK BOLEH Diunggah:**
   - `.env` lokal (buat file `.env` baru khusus produksi langsung di cPanel!)
   - `node_modules/`
   - `.git/` dan `.github/`
   - `tests/` dan `phpunit.xml`
   - `storage/logs/*.log` dan `storage/framework/views/*.php`
   - `bootstrap/cache/*.php` (sisakan `.gitignore` saja)
   - File `.zip`, skrip FTP/deploy sementara, atau kredensial rahasia apa pun.

---

## 2. Atur Versi PHP & Ekstensi di cPanel

1. Masuk ke **cPanel** → buka menu **Select PHP Version** (atau **MultiPHP Manager** bila memakai EasyApache).
2. Pilih **PHP 8.4** sebagai versi aktif lalu klik **Set as current**.
3. Buka tab **Extensions** pada **Select PHP Version** dan pastikan ekstensi berikut **tercentang**:
   - **Wajib untuk `minishlink/web-push` (Web Push Notification):**
     - `openssl`
     - `curl`
     - `mbstring`
     - `gmp` **atau** `bcmath` *(sangat disarankan aktifkan keduanya agar enkripsi VAPID cepat)*
   - **Wajib untuk Laravel & MySQL:**
     - `pdo_mysql` (atau `nd_pdo_mysql`), `ctype`, `fileinfo`, `json`, `tokenizer`, `xml`, `intl`.

---

## 3. Buat Database MySQL di cPanel

1. Buka menu **MySQL Databases** (atau **Manage My Databases**) di cPanel.
2. Bagian **Create New Database**: buat database baru (contoh: `cpaneluser_jalurbelajar`).
3. Bagian **MySQL Users → Add New User**: buat user database baru beserta kata sandi kuat (catat nama DB, username, dan password).
4. Bagian **Add User To Database**: pilih user dan database tersebut → klik **Add** → centang **ALL PRIVILEGES** → klik **Make Changes**.

---

## 4. Unggah File dengan Struktur Aman (Di Luar `public_html`)

Agar file `.env` dan kode sumber tidak bisa diakses langsung dari browser, letakkan folder proyek Laravel **di luar `public_html`**.

1. Buka menu **File Manager** di cPanel.
2. Di direktori home (`/home/username/`), buat folder baru bernama **`jalurbelajar`**.
3. Unggah seluruh file proyek (kecuali isi `public/`) ke `/home/username/jalurbelajar/`.
4. Pindahkan seluruh **isi** folder `public/` ke document root domain Anda (biasanya `/home/username/public_html/`).
   - **WAJIB CEK PWA / SERVICE WORKER:** Pastikan file **`sw.js`** dan **`manifest.webmanifest`** berada **tepat di akar domain**:
     - `/home/username/public_html/sw.js` → dapat dibuka di `https://domain-anda.com/sw.js`
     - `/home/username/public_html/manifest.webmanifest` → dapat dibuka di `https://domain-anda.com/manifest.webmanifest`
     - Ini wajib agar *scope* Service Worker mencakup seluruh situs (`/`).
5. Edit `/home/username/public_html/index.php` (klik kanan → **Edit**) dan sesuaikan path menuju folder `jalurbelajar`:
   ```php
   <?php

   use Illuminate\Foundation\Application;
   use Illuminate\Http\Request;

   define('LARAVEL_START', microtime(true));

   // Cek mode maintenance
   if (file_exists($maintenance = __DIR__.'/../jalurbelajar/storage/framework/maintenance.php')) {
       require $maintenance;
   }

   // Autoloader Composer
   require __DIR__.'/../jalurbelajar/vendor/autoload.php';

   // Bootstrap Laravel
   /** @var Application $app */
   $app = require_once __DIR__.'/../jalurbelajar/bootstrap/app.php';

   $app->handleRequest(Request::capture());
   ```

---

## 5. Konfigurasi `.env` Produksi & Kunci VAPID

1. Di **File Manager**, masuk ke `/home/username/jalurbelajar/`, salin `.env.example` menjadi **`.env`**, lalu edit isinya:
   ```ini
   APP_NAME=JalurBelajar
   APP_ENV=production
   APP_KEY=
   APP_DEBUG=false
   APP_URL=https://domain-anda.com

   APP_TIMEZONE=Asia/Jakarta
   APP_LOCALE=id
   APP_FALLBACK_LOCALE=id
   APP_FAKER_LOCALE=id_ID

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=cpaneluser_jalurbelajar
   DB_USERNAME=cpaneluser_dbuser
   DB_PASSWORD=KATA_SANDI_DB_KUAT

   SESSION_DRIVER=database
   CACHE_STORE=database
   QUEUE_CONNECTION=sync

   MAIL_MAILER=smtp
   MAIL_HOST=mail.domain-anda.com
   MAIL_PORT=465
   MAIL_USERNAME=noreply@domain-anda.com
   MAIL_PASSWORD=KATA_SANDI_EMAIL
   MAIL_SCHEME=smtps
   MAIL_FROM_ADDRESS="noreply@domain-anda.com"
   MAIL_FROM_NAME="JalurBelajar"

   # Wajib diisi untuk notifikasi Web Push (buat pada langkah di bawah)
   VAPID_PUBLIC_KEY=
   VAPID_PRIVATE_KEY=
   VAPID_SUBJECT=mailto:admin@domain-anda.com
   ```
   > **Catatan Nilai Sistem:** Batas aplikasi seperti kuota hari istirahat (`2`/minggu), ambang lencana, jam pengingat default (`19:00`/`21:00`), batas import, dan interval heartbeat (`30` dtk) / autopause (`2` mnt) diatur di `config/jalurbelajar.php` dan dapat di-override lewat `.env` tanpa halaman admin.
   > **Penting:** Browser mewajibkan **HTTPS (`https://`)** agar Web Push Notification dan PWA berfungsi di laptop maupun HP.

2. **Cara Membuat Pasangan Kunci VAPID** (jalankan di **Terminal** cPanel atau di laptop lokal Anda):
   ```bash
   cd ~/jalurbelajar
   php -r "require 'vendor/autoload.php'; \$k = Minishlink\WebPush\VAPID::createVapidKeys(); echo 'VAPID_PUBLIC_KEY='.\$k['publicKey'].PHP_EOL.'VAPID_PRIVATE_KEY='.\$k['privateKey'].PHP_EOL;"
   ```
   Salin kedua baris hasilnya ke `.env` produksi. **Jangan pernah menyimpan `VAPID_PRIVATE_KEY` ke Git.**

---

## 6. Generate Key, Migrasi Database, Izin Folder & Cache

### Jika cPanel Memiliki Menu **Terminal** (atau SSH):
```bash
cd ~/jalurbelajar

# 1. Buat APP_KEY baru
php artisan key:generate --force

# 2. Jalankan migrasi tabel MySQL
php artisan migrate --force

# 3. Buat symlink storage (jika dibutuhkan di kemudian hari)
php artisan storage:link

# 4. Atur izin tulis folder storage & bootstrap/cache
chmod -R 775 storage bootstrap/cache

# 5. Aktifkan cache konfigurasi, route, dan view produksi
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Alternatif Jika cPanel TIDAK Memiliki Terminal:
- **`APP_KEY`:** jalankan `php artisan key:generate --show` di laptop lokal Anda, lalu tempel nilainya (`base64:...`) ke `APP_KEY=` di `.env` produksi.
- **Migrasi Database:** ekspor struktur SQL bersih dari lokal (`mysqldump -u root --no-data jalurbelajar > schema.sql` atau lewat phpMyAdmin lokal), lalu buka menu **phpMyAdmin** di cPanel → pilih database produksi → tab **Import** → unggah file `.sql` tersebut.
- **Izin Folder:** di **File Manager**, klik kanan folder `storage` dan `bootstrap/cache` → **Change Permissions** → set ke `0775` (centang Read/Write/Execute untuk User & Group).

---

## 7. Pasang Cron Job Tiap Menit (Wajib untuk Autopause & Pengingat)

Laravel Scheduler di JalurBelajar menjalankan:
- `sessions:autopause` (tiap menit — menjeda sesi jika tab ditutup > 2 menit)
- `reminders:send` (tiap menit — mengirim pengingat harian, streak terancam, & ulasan sesuai zona waktu pengguna)
- `summaries:send-weekly` (tiap jam — mengirim email ringkasan mingguan tiap Senin 07:00 waktu pengguna)

**Langkah di cPanel:**
1. Buka menu **Cron Jobs**.
2. Pada **Common Settings**, pilih **Once Per Minute (`* * * * *`)**.
3. Masukkan perintah lengkap di kolom **Command** (sesuaikan `username` dan path PHP 8.4 hosting Anda, umumnya `/usr/local/bin/ea-php84` atau `/usr/local/bin/php`):
   ```bash
   /usr/local/bin/ea-php84 /home/username/jalurbelajar/artisan schedule:run >> /home/username/jalurbelajar/storage/logs/cron.log 2>&1
   ```
4. Klik **Add New Cron Job**.
5. **Cara memastikan cron berjalan:** tunggu 2–3 menit, lalu buka `/home/username/jalurbelajar/storage/logs/cron.log` di **File Manager**. Jika terlihat log `Running ['artisan' sessions:autopause]` dan `Running ['artisan' reminders:send]`, berarti cron aktif. *(Setelah dipastikan berjalan lancar, Anda boleh mengganti `>> .../cron.log` menjadi `>> /dev/null 2>&1` agar file log tidak membesar.)*

---

## 8. Aktifkan HTTPS (SSL) & Backup Database Harian

1. **HTTPS (SSL):**
   - Buka menu **SSL/TLS Status** di cPanel → klik **Run AutoSSL** untuk memasang sertifikat Let's Encrypt gratis pada domain Anda.
   - Tambahkan pengalihan paksa HTTP → HTTPS di bagian paling atas `/home/username/public_html/.htaccess`:
     ```apache
     RewriteEngine On
     RewriteCond %{HTTPS} !=on
     RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
     ```
2. **Backup Database Harian:**
   - Buka menu **Cron Jobs** → pilih **Once Per Day (`0 2 * * *`)** → buat folder `/home/username/backups/` lalu pasang perintah:
     ```bash
     mysqldump -u cpaneluser_dbuser -p'KATA_SANDI_DB_KUAT' cpaneluser_jalurbelajar | gzip > /home/username/backups/db-$(date +\%Y-\%m-\%d).sql.gz
     ```
   - Atau gunakan fitur **JetBackup / Backup Wizard** bawaan cPanel.

---

## 9. Cara Update & Rollback Sederhana

### Update Rutin
1. Di lokal: jalankan `npm run build`, uji perubahan, commit & push ke GitHub.
2. Di cPanel: backup database terlebih dahulu (`phpMyAdmin → Export`), lalu aktifkan mode maintenance: `php artisan down`.
3. Unggah file yang berubah ke `/home/username/jalurbelajar/` dan perbarui `/home/username/public_html/build/` (serta `sw.js`/`manifest.webmanifest` bila berubah).
4. Jalankan:
   ```bash
   cd ~/jalurbelajar
   php artisan migrate --force
   php artisan config:clear
   php artisan route:clear
   php artisan view:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan up
   ```

### Rollback Cepat (Jika Ada Masalah)
1. Aktifkan `php artisan down`.
2. Kembalikan salinan folder sebelumnya (simpan 1 versi rilis terakhir di `/home/username/jalurbelajar-backup/`) dan restore database dari backup `.sql.gz` terbaru bila ada perubahan skema.
3. Bersihkan cache (`php artisan optimize:clear`) lalu jalankan `php artisan up`.

---

## 10. Checklist Smoke Test Pasca-Deploy

Jalankan seluruh poin ini segera setelah deploy selesai:
- [ ] Akses `https://domain-anda.com` terbuka dengan gembok HTTPS valid (tidak ada peringatan mixed content).
- [ ] `https://domain-anda.com/sw.js` dan `https://domain-anda.com/manifest.webmanifest` mengembalikan HTTP `200`.
- [ ] Registrasi akun baru (wajib centang S&K) & Login berhasil.
- [ ] Buat tujuan baru → tambah tahap & topik → pastikan 1 sub-tugas default otomatis terbuat.
- [ ] Klik **Buka** pada topik → masuk **Detail Topik** (hanya daftar sub-tugas).
- [ ] Klik **Mulai** → Mode Fokus timer berjalan → klik **Istirahat** & **Lanjut** → coba pindah halaman → pilih **Simpan dan keluar** → kembali ke Detail Topik (status `dijeda`, tombol `Lanjutkan`).
- [ ] Klik **Lanjutkan** → klik **Selesai** → sub-tugas terkunci permanen (tidak ada tombol ubah/hapus), isi refleksi, **streak menyala** dengan animasi, **pet berubah** ke tahap `anak` ceria.
- [ ] Buka halaman **Streak** → tandai **Hari Istirahat** (kuota berkurang 1), lalu batalkan (kuota kembali).
- [ ] Buka **Pengaturan Notifikasi** → klik **Aktifkan Notifikasi Perangkat** → klik **Kirim Notifikasi Uji**:
  - [ ] Berhasil muncul di **Laptop** (Chrome/Edge/Firefox).
  - [ ] Berhasil muncul di **HP Android** (Chrome).
  - [ ] Berhasil muncul di **iPhone** (Safari → *Add to Home Screen* → buka dari ikon aplikasi → izinkan notifikasi).
- [ ] Uji **Import Roadmap** (unggah/tempel teks → Pratinjau → Simpan → Urungkan).
- [ ] Uji halaman error `404` (buka `/halaman-tidak-ada`) tampil rapi tanpa stack trace.
- [ ] Uji halaman Paket B: **Target**, **Ringkasan** (4 tab), **Jurnal**, dan **Ulasan** (balik kartu & nilai).

---

## 11. Checklist Keamanan Produksi

- [ ] `APP_ENV=production` dan `APP_DEBUG=false` di `.env` produksi.
- [ ] Akses `https://domain-anda.com/.env` mengembalikan `403` atau `404` (file `.env` berada di luar `public_html`).
- [ ] `APP_KEY` unik produksi (berbeda dari lokal) dan `VAPID_PRIVATE_KEY` tidak ada di repositori Git.
- [ ] Seluruh trafik diarahkan paksa ke `https://` dengan sertifikat SSL aktif.
- [ ] Hak akses file `.env` adalah `0640` atau `0600`.
- [ ] Cron `schedule:run` aktif tiap menit dan backup database harian berjalan.
- [ ] Akun demo tidak dibiarkan memakai kata sandi bawaan (`password`) di server produksi.
