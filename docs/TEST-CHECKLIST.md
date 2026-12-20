# JalurBelajar — Checklist Uji Manual & Pasca-Deploy (`docs/TEST-CHECKLIST.md`)

Gunakan daftar periksa ini untuk verifikasi manual per kriteria penerimaan, responsivitas, aksesibilitas, lintas browser, notifikasi nyata, dan pemeriksaan rutin setiap selesai deploy ke hosting.

---

## 1. Uji Fungsional — Paket A (Wajib)

### 1.1 Autentikasi, S&K & Profil
- [ ] Buka `/register`: coba daftar tanpa mencentang kotak **Syarat & Ketentuan** → muncul pesan validasi bahasa Indonesia, akun tidak terbuat.
- [ ] Centang S&K lalu daftar → berhasil masuk ke `/dashboard`, `terms_accepted_at` tercatat.
- [ ] Buka `/profile`: ubah **Zona Waktu** (mis. `Asia/Makassar` lalu kembali `Asia/Jakarta`) → tersimpan dan tampil di halaman Notifikasi.
- [ ] Uji **Hapus Akun** pada akun percobaan dengan kata sandi benar → akun dan seluruh datanya terhapus, diarahkan ke `/`.

### 1.2 Struktur Roadmap, Sub-tugas Default & Detail Topik
- [ ] Buat tujuan baru di `/goals/create` → tampil di `/goals` dan `/dashboard`.
- [ ] Tambah tahap dan topik di `/goals/{goal}` → tombol pada baris topik hanya **Buka** (tidak ada `Mulai`, `Lanjutkan`, atau `History` di roadmap).
- [ ] Klik **Buka** pada topik baru → masuk **Detail Topik** (`/topics/{topic}`), tampil **hanya daftar sub-tugas**, dan otomatis ada 1 sub-tugas default bernama sama dengan topik berstatus `belum` dengan tombol **Mulai**.
- [ ] Coba hapus tujuan dengan mengetik nama tujuan yang salah → tombol hapus tetap nonaktif / ditolak server; ketik nama persis sama → tujuan terhapus.

### 1.3 Mode Fokus, Keluar Sesi & Aturan Terkunci Permanen
- [ ] Klik **Mulai** → masuk Mode Fokus (`/tasks/{task}/focus`), timer berjalan per detik dan heartbeat tercatat tiap 30 detik.
- [ ] Klik **Istirahat** → timer fokus berhenti, waktu istirahat bertambah, tombol berubah menjadi **Lanjut**. Klik **Lanjut** → timer fokus lanjut.
- [ ] Muat ulang halaman (`F5`) → dialog `beforeunload` muncul; setelah dimuat ulang, durasi fokus tetap akurat dari server.
- [ ] Tambah **Sumber Belajar** (uji URL `javascript:alert(1)` ditolak; `https://...` diterima) dan **Catatan** di halaman Mode Fokus.
- [ ] Saat sesi berjalan, coba klik tautan **Dashboard** di sidebar → muncul modal **Simpan progres ini?** dengan 3 tombol: `Simpan dan keluar`, `Keluar tanpa menyimpan`, `Batal`.
  - [ ] Pilih **Simpan dan keluar** → kembali ke Detail Topik, status sub-tugas `dijeda`, muncul tombol **Lanjutkan**, **History**, dan **Buang progres**.
  - [ ] Buka sub-tugas lain sambil ada sesi aktif → ditolak dengan pesan jelas dan tautan ke sesi aktif.
  - [ ] Klik **Lanjutkan**, tambah catatan baru, lalu klik tautan internal → pilih **Keluar tanpa menyimpan** → catatan baru dibuang dan status kembali ke keadaan sebelumnya (`dijeda`).
- [ ] Uji autopause: mulai sesi, biarkan tab tertutup > 2 menit, jalankan `php artisan sessions:autopause` → saat kembali, sub-tugas berstatus `dijeda` dengan penanda *Dijeda otomatis* dan opsi **Buang progres**.
- [ ] Klik **Lanjutkan** lalu **Selesai** → sub-tugas berubah menjadi **terkunci permanen** (ringkasan waktu, jumlah sesi, tanggal, catatan, sumber, refleksi, dan tombol **History** saja; tidak ada tombol ubah/hapus/batal).
- [ ] Isi **Refleksi** opsional (*"Apa yang kamu pelajari?"*) lalu simpan.
- [ ] Pastikan animasi **streak menyala** muncul bila ini sub-tugas pertama yang selesai hari ini.
- [ ] Coba hapus topik atau tahap yang memuat sub-tugas selesai → tombol hapus tidak tampil / ditolak dengan pesan jelas.
- [ ] Selesaikan seluruh sub-tugas dalam satu topik → status topik otomatis menjadi **Selesai**.

### 1.4 Streak, Pet, Kalender, Hari Istirahat & Lencana
- [ ] Buka `/streak`: tampil pet besar (SVG murni), angka streak saat ini, rekor, kalender 12 minggu (menyala/istirahat/kosong), dan 8 lencana (`3, 7, 14, 30, 60, 100, 200, 365` hari).
- [ ] Tandai **Hari Istirahat** untuk hari ini atau tanggal mendatang → sisa kuota minggu ini berkurang (`maks 2/minggu`).
- [ ] Coba tandai tanggal yang sudah lewat atau hari ke-3 di minggu yang sama → ditolak dengan pesan jelas.
- [ ] Batalkan hari istirahat sebelum hari berakhir → kuota kembali.
- [ ] Di lokal, uji `php artisan dev:simulate-streak demo@jalurbelajar.test --scenario=broken` → pet kembali ke `telur` (suasana `sedih`), rekor tetap, lencana tetap terbuka.

### 1.5 Import Roadmap
- [ ] Unduh template CSV, JSON, dan Markdown di `/import`.
- [ ] Tempel teks Markdown (dengan 1 topik tanpa sub-tugas) → Pratinjau menampilkan jumlah tahap/topik/sub-tugas default → klik **Import** → masuk halaman Roadmap tujuan.
- [ ] Selesaikan 1 sub-tugas hasil import lalu klik **Urungkan** → item yang belum selesai terhapus, item terkunci tetap aman.

---

## 2. Uji Fungsional — Paket B
- [ ] **Target (`/targets`):** buat target harian (menit), mingguan per tujuan (sub-tugas), bulanan satu periode, dan tahunan → progres tampil di `/targets` dan `/dashboard`, hapus target berfungsi.
- [ ] **Ringkasan (`/summary`):** pindah ke 4 tab (`Hari ini`, `Minggu ini`, `Bulan ini`, `Tahun ini`) → metrik, perbandingan periode lalu, tujuan terbanyak, hari terbaik, dan progres target periode itu tampil benar.
- [ ] **Jurnal (`/journal`):** refleksi dari tombol Selesai muncul di timeline per tanggal; uji pencarian kata kunci dan filter tujuan.
- [ ] **Ulasan (`/reviews`):** buat kartu dari tombol **Buat Kartu** di Mode Fokus maupun di `/reviews`; klik **Lihat Jawaban** → uji 4 penilaian (`Lupa`, `Sulit`, `Baik`, `Mudah`) → pastikan ulasan **tidak** menyalakan streak.

---

## 3. Uji Responsivitas, Aksesibilitas & Lintas Browser

### 3.1 Responsivitas (Mobile-First)
- [ ] Layar **360 px** (HP kecil): tidak ada overflow horizontal (`scroll-x`), drawer sidebar buka/tutup mulus, tombol aksi min. tinggi `44px`, kalender 12 minggu dapat digulir rapi.
- [ ] Layar **768 px** (tablet) dan **1280 px+** (desktop): sidebar permanen di kiri, kartu tujuan & grid metrik proporsional.

### 3.2 Aksesibilitas
- [ ] Seluruh `<input>`, `<select>`, dan `<textarea>` memiliki `<label>` terhubung (`for`/`id`) atau `aria-label`.
- [ ] Kontras tombol utama (`#B84A45` + teks putih > 5.1:1) dan teks tubuh (`slate-900`/`slate-700`) memenuhi WCAG AA.
- [ ] Komponen **Pet SVG** memiliki atribut `role="img"` dan `aria-label` deskriptif bahasa Indonesia sesuai tahap & suasana.
- [ ] Navigasi keyboard (`Tab`, `Enter`, `Escape`) berfungsi wajar termasuk tautan *Loncat ke konten*.

### 3.3 Lintas Browser
- [ ] **Google Chrome** (Desktop & Android)
- [ ] **Mozilla Firefox** (Desktop)
- [ ] **Microsoft Edge** (Desktop)
- [ ] **Apple Safari** (macOS & iOS)

---

## 4. Uji Notifikasi Nyata (Web Push, PWA & Email Cadangan)
- [ ] **Laptop (Chrome/Edge/Firefox):** buka `/settings/notifications` → klik **Aktifkan Notifikasi Perangkat** → izinkan browser → klik **Kirim Notifikasi Uji** → notifikasi sistem muncul dan mengarah ke halaman aplikasi saat diklik.
- [ ] **HP Android (Chrome, wajib HTTPS):** buka domain HTTPS → aktifkan notifikasi → klik **Kirim Notifikasi Uji** → notifikasi muncul di panel notifikasi Android (meski tab sedang di latar belakang).
- [ ] **iPhone (iOS 16.4+ Safari, wajib HTTPS + PWA):** buka di Safari → ketuk **Bagikan** → **Tambah ke Layar Utama (Add to Home Screen)** → buka aplikasi dari ikon Home Screen → aktifkan notifikasi → klik **Kirim Notifikasi Uji** → notifikasi iOS muncul.
- [ ] **Email Cadangan:** aktifkan saklar Email cadangan → uji pengiriman email pengingat masuk (cek inbox/spam).

---

## 5. Checklist Uji di Hosting Setiap Kali Ada Update (Pasca-Deploy)

Jalankan daftar ringkas ini setiap selesai mengunggah pembaruan ke cPanel:
1. [ ] Buka `https://domain-anda.com` → status HTTPS hijau, tidak ada error 500 atau aset CSS/JS pecah (cek tab Network).
2. [ ] Buka `https://domain-anda.com/sw.js` dan `https://domain-anda.com/manifest.webmanifest` → HTTP `200`.
3. [ ] Cek `https://domain-anda.com/.env` → mengembalikan `403` atau `404` (file rahasia tidak terekspos).
4. [ ] Login → cek `/dashboard`, `/goals`, `/streak`, `/targets`, `/summary`, `/journal`, `/reviews` memuat tanpa error.
5. [ ] Uji 1 alur cepat Mode Fokus (`Mulai` → `Istirahat` → `Lanjut` → `Simpan dan keluar` → `Lanjutkan` → `Selesai`) → timer & streak merespons normal.
6. [ ] Klik **Kirim Notifikasi Uji** di `/settings/notifications` → notifikasi masuk ke perangkat uji.
7. [ ] Cek log cron (`storage/logs/cron.log`) atau `storage/logs/laravel.log` → pastikan `schedule:run` berjalan tiap menit dan tidak ada exception baru.
