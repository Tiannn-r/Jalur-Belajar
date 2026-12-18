# JalurBelajar

Website untuk membantu menetapkan tujuan belajar, menyusun roadmap bertahap (tahap > topik > sub-tugas), mencatat sumber belajar serta catatan, dan memantau progres belajar.

## Teknologi

- PHP 8.4+ dan Laravel (stack Blade)
- Laravel Breeze, Tailwind CSS, dan Alpine.js
- Database MySQL atau MariaDB
- Zona waktu default `Asia/Jakarta` dan bahasa tampilan Indonesia (`id`)

## Prasyarat Lokal

Pastikan perangkat Anda sudah memiliki:

- PHP 8.4+ beserta ekstensi `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `intl`, `zip`
- Composer
- Node.js dan npm
- MySQL atau MariaDB (misalnya lewat Laragon, XAMPP, atau instalasi mandiri)

## Cara Menjalankan di Lokal

1. **Salin file konfigurasi lingkungan**

   ```bash
   cp .env.example .env
   ```

   Di Windows PowerShell:

   ```powershell
   Copy-Item .env.example .env
   ```

2. **Buat database MySQL**

   Buat database kosong bernama `jalurbelajar` di MySQL/MariaDB lokal Anda, lalu sesuaikan `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di file `.env`.

3. **Pasang dependensi PHP dan buat kunci aplikasi**

   ```bash
   composer install
   php artisan key:generate
   ```

4. **Jalankan migrasi dan seeder demo**

   ```bash
   php artisan migrate --seed
   ```

5. **Pasang dependensi frontend dan build aset**

   ```bash
   npm install
   npm run build
   ```

   > Catatan Windows PowerShell: jika muncul error ExecutionPolicy saat menjalankan `npm`, gunakan `npm.cmd install` dan `npm.cmd run build`.

   Saat sedang mengembangkan tampilan, Anda juga bisa menjalankan `npm run dev` di terminal terpisah. Untuk hosting cPanel, cukup unggah hasil build `npm run build` di folder `public/build`.

6. **Jalankan server lokal**

   ```bash
   php artisan serve
   ```

   Buka `http://127.0.0.1:8000` di browser.

## Akun Demo

Setelah menjalankan `php artisan migrate --seed`, Anda dapat masuk menggunakan akun demo:

- **Email:** `demo@jalurbelajar.test`
- **Kata sandi:** `password`

## Menjalankan Pengujian

Pengujian otomatis menggunakan database SQLite in-memory (diatur di `phpunit.xml`):

```bash
php artisan test
```
