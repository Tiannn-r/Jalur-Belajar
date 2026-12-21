# JalurBelajar: Planning dan PRD

*v2.0 (Final Planning Paket A & Paket B) · 20 Desember 2026*

## Ringkasan dan Asumsi

JalurBelajar adalah website untuk membantu seseorang mempelajari hal baru secara terarah dan konsisten: pengguna menetapkan tujuan belajar, menyusun atau mengimpor roadmap (`tujuan > tahap > topik > sub-tugas`), belajar lewat **Mode Fokus** dengan timer berbasis server, menjaga **streak global** bersama visual **pet** (SVG/CSS), mengatur **hari istirahat**, menerima **pengingat Web Push/PWA** (dengan email cadangan), mengumpulkan **lencana**, serta (pada Paket B) mengelola **Target**, **Ringkasan**, **Jurnal otomatis**, dan **Ulasan (flashcard)**.

Asumsi dasar proyek:

- Versi awal dipakai pribadi oleh pemilik proyek, namun seluruh struktur data dan otorisasi tetap multi-user (`user_id` + Policy) agar siap dibuka untuk umum.
- Bahasa antarmuka: Indonesia. Zona waktu default: `Asia/Jakarta` (dapat diubah per akun di `users.timezone`).
- Teknologi: Laravel stabil (PHP 8.4) + MySQL/MariaDB + Laravel Breeze (Blade) + Tailwind CSS + Alpine.js + Web Push (`minishlink/web-push`) + PWA, berjalan di hosting cPanel / shared hosting dengan cron tiap menit (`php artisan schedule:run`).
- Tidak ada konsep status konsistensi (*Konsisten, Cukup, Mulai kendor, Tidak aktif*), tidak ada catat sesi manual, dan tidak ada aturan hari belajar 5 menit.

Dokumen terkait:

- `.agents/rules/jalurbelajar.md`: aturan proyek untuk agent dan standar kode.
- `docs/PLAN.md`: blueprint teknis lengkap (sitemap, wireframe, route & endpoint AJAX, kontrak JSON per view, ERD & skema 19 tabel, aturan bisnis, checklist Paket A & Paket B).
- `Asset Jalur Belajar/MD/SYARAT-KETENTUAN.md`: draf Syarat & Ketentuan dan Kebijakan Privasi.
- `Asset Jalur Belajar/Image/wireframe-roadmap.jpg`: referensi visual gaya layout bersih.

---

## Bagian 1: Planning Proyek

### 1.1 Visi dan tujuan

Visi: membuat proses belajar hal baru menjadi jelas, terfokus, terukur, dan konsisten setiap hari — dari menyusun roadmap hingga menyelesaikan sub-tugas dalam Mode Fokus.

Tujuan proyek:

- Menyediakan satu ruang untuk tujuan belajar, roadmap bertingkat, Mode Fokus, materi, catatan, refleksi, dan riwayat sesi permanen.
- Mengurangi kebingungan memulai lewat struktur `tujuan > tahap > topik > sub-tugas` (termasuk impor roadmap dari file/teks).
- Menjaga kebiasaan belajar lewat streak global, pet progresif, hari istirahat terukur, lencana permanen, dan pengingat Web Push/PWA.
- Menyediakan evaluasi belajar mendalam pada Paket B (target periode, ringkasan, jurnal otomatis, dan ulasan spaced repetition).

### 1.2 Ruang lingkup (Terbagi Paket A dan Paket B)

**Paket A — Inti Wajib (dikerjakan & disetujui terlebih dahulu):**

- Autentikasi lengkap (registrasi + persetujuan S&K, login dengan rate limit, logout, reset password, ubah profil/zona waktu, hapus akun).
- Struktur `Tujuan > Tahap > Topik > Sub-tugas`, dengan sub-tugas default otomatis bila topik tidak punya sub-tugas.
- Halaman Roadmap tujuan (tahap & topik, tombol `Buka` pada topik) dan Detail Topik (hanya daftar sub-tugas dengan tombol `Mulai`, `Lanjutkan` + `History`, atau status `Selesai` terkunci permanen).
- Mode Fokus (timer server-side, `Istirahat`/`Lanjut`, `Selesai` + refleksi opsional + ringkasan + animasi streak, form Sumber belajar & Catatan per sub-tugas/sesi, modal keluar 3 pilihan, `beforeunload`, heartbeat 30 detik, autopause > 2 menit + opsi `Buang progres`, hanya 1 sesi berjalan per akun).
- Streak global per akun (pergantian hari 00:00 zona waktu user, rekor, kalender 12 minggu), Pet SVG/CSS 5 tahap & 4 suasana, Hari Istirahat (maks 2/minggu), dan 8 Lencana streak permanen.
- Pengingat wajib via Web Push & PWA (`manifest.webmanifest`, `sw.js`, `minishlink/web-push`, VAPID) + email cadangan; seluruh pengaturan pengguna (profil, zona waktu, saklar notifikasi ON/OFF, jam pengingat harian default 19:00 & streak terancam default 21:00, email cadangan & ringkasan mingguan, kata sandi, hapus akun) berada di **satu halaman Pengaturan** tanpa submenu; seluruh nilai sistem dipusatkan di `config/jalurbelajar.php` dan `.env` (tanpa halaman admin).
- Import roadmap 4 langkah (Markdown/teks tempel, CSV, JSON) dengan pratinjau, transaksi tunggal, dan `Urungkan import` (tidak menghapus item terkunci).
- Halaman Syarat & Ketentuan, Kebijakan Privasi, dan halaman error 403/404/500.

**Paket B — Evaluasi & Penguatan (dikerjakan setelah Paket A selesai & disetujui):**

- **Target:** harian, mingguan, bulanan, tahunan; metrik menit belajar atau sub-tugas selesai; global atau per tujuan; berulang atau satu periode.
- **Ringkasan:** tab Hari ini, Minggu ini, Bulan ini, Tahun ini (metrik waktu, sub-tugas selesai, hari menyala, sesi, tujuan terbanyak, perbandingan periode sebelumnya, progres target, hari terbaik) + opsi email ringkasan mingguan (default mati).
- **Jurnal otomatis:** timeline per tanggal berisi refleksi dari tombol Selesai dan entri otomatis (sub-tugas, tujuan, durasi), dengan pencarian dan filter tujuan.
- **Ulasan (Flashcard):** kartu tanya-jawab dibuat dari Mode Fokus atau catatan, jadwal ulang interval `1, 3, 7, 14, 30` hari dengan penilaian `Lupa`, `Sulit`, `Baik`, `Mudah` (tidak menyalakan streak), plus pengingat ulasan opsional.

**Di luar cakupan v2.0:** video kursus sendiri, fitur sosial (komentar, pertemanan, berbagi publik), aplikasi mobile native, pembayaran/langganan, integrasi kalender eksternal, impor otomatis URL/Notion/Google Sheets, penguraian teks bebas AI, dan pencatatan sesi belajar manual.

### 1.3 Teknologi

- Backend: Laravel versi stabil terbaru (PHP 8.4+), MySQL atau MariaDB.
- Frontend: Blade + Tailwind CSS + Alpine.js (tanpa React, Vue, atau Inertia).
- Autentikasi: Laravel Breeze (stack Blade).
- Notifikasi & PWA: `minishlink/web-push` (VAPID di `.env`), `public/manifest.webmanifest`, `public/sw.js`, serta email cadangan via Laravel Mail.
- Penjadwalan: Laravel Scheduler dijalankan cron tiap menit (`php artisan schedule:run`) untuk `sessions:autopause`, `reminders:send`, dan email ringkasan mingguan (Paket B).
- Hosting: cPanel / shared hosting. Build aset (`npm run build`) dilakukan di lokal, hasilnya diunggah ke server.

### 1.4 Alur Kerja (Workflow) 6 Tahap

Setiap tahap teknis (Tahap 2, 3, 4, dan 6) dikerjakan dalam dua gelombang: **Paket A dulu hingga disetujui**, lalu **Paket B**.

1. **Tahap 1 — Buat Planning:** Finalisasi `docs/PRD.md`, `.agents/rules/jalurbelajar.md`, dan `docs/PLAN.md` (sitemap, wireframe, route + AJAX, kontrak JSON, ERD, aturan bisnis, checklist Paket A & B).
2. **Tahap 2 — Frontend Develop:** Seluruh tampilan mobile-first (360 px–desktop) dengan Blade + Tailwind + Alpine.js memakai `MockData` dan `routes/mock.php` (Paket A dulu → persetujuan → Paket B).
3. **Tahap 3 — Backend Develop:** Migration, model, factory, seeder (termasuk seeder aktivitas 90 hari), Policy, FormRequest, seluruh Service (`StudySessionService`, `StreakCalculator`, `RestDayService`, `PetState`, `BadgeAwarder`, `RoadmapImportService`, Web Push, dll.), Controller, `routes/app.php`, dan `docs/BACKEND-NOTES.md` (Paket A dulu → persetujuan → Paket B).
4. **Tahap 4 — Integrasi FE ke BE:** Menghubungkan `routes/web.php` ke `routes/app.php`, menghapus mock, menghubungkan seluruh form, Mode Fokus AJAX + heartbeat, streak, PWA/Web Push, import, dan smoke test lokal (Paket A dulu → persetujuan → Paket B).
5. **Tahap 5 — Deployment:** `DEPLOY.md` lengkap untuk cPanel (PHP 8.4 & ekstensi web-push, VAPID, HTTPS, `sw.js`/`manifest.webmanifest` di akar domain, cron tiap menit, backup), build produksi `npm run build`, dan checklist smoke test.
6. **Tahap 6 — Testing:** Suite pengujian otomatis lengkap (otorisasi, aturan terkunci, sesi & autopause, streak & pergantian 00:00, rest day, pet & badge, pengingat, import, Paket B), audit performa/N+1, `docs/TEST-CHECKLIST.md`, dan `docs/TEST-REPORT.md`.

### 1.5 Risiko dan mitigasi

- **Timer melenceng saat tab ditutup atau halaman dimuat ulang:** Hitung durasi murni dari timestamp server (`started_at`, `paused_seconds`, `last_heartbeat_at`) + heartbeat tiap 30 detik + cron `sessions:autopause` (> 2 menit).
- **Data progres selesai terhapus tak sengaja:** Kunci permanen sub-tugas `selesai` di Policy & Service; blokir hapus topik/tahap yang berisi item terkunci; hapus tujuan wajib mengetik nama tujuan persis.
- **Notifikasi Web Push tidak muncul di iPhone Safari biasa:** Sediakan panduan singkat di Pengaturan Notifikasi untuk **Add to Home Screen (PWA)** di iOS serta email cadangan.
- **Notifikasi terkirim ganda karena cron tiap menit:** Catat setiap pengiriman di `notification_logs` dengan unique constraint per user/tipe/tanggal.
- **Kontrak FE dan BE tidak cocok:** Kunci struktur JSON tiap view dan route di `docs/PLAN.md` sejak Tahap 1.
- **Format import tidak konsisten atau berbahaya:** Wajib pratinjau, validasi UTF-8 & batas item, netralisasi awalan formula CSV (`=`, `+`, `-`, `@`), transaksi database tunggal, dan `Urungkan import` yang menghormati item terkunci.

---

## Bagian 2: Product Requirements Document (PRD)

### 2.1 Masalah yang Diselesaikan

1. Materi belajar dan urutan topik tidak terstruktur.
2. Saat mulai belajar mudah terdistraksi dan tidak tahu total waktu belajar nyata per sub-tugas.
3. Progres dan catatan tersebar tanpa riwayat sesi permanen.
4. Sulit menjaga konsistensi harian tanpa streak, toleransi hari istirahat, dan pengingat tepat waktu.

### 2.2 Kebutuhan Fungsional — Paket A (Wajib)

**FR-A1 Akun & Keamanan**
- Registrasi (wajib centang persetujuan Syarat & Ketentuan, menyimpan `terms_accepted_at`), login (rate limit), logout, reset password, ubah profil termasuk zona waktu (`users.timezone`, default `Asia/Jakarta`).
- Hapus akun menghapus seluruh data pengguna secara permanen (termasuk data terkunci).

**FR-A2 Struktur Tujuan, Tahap, Topik, dan Sub-tugas**
- Satu akun memiliki banyak tujuan (`goals`: judul, deskripsi, motivasi, level awal, level target, tanggal mulai, tanggal target, prioritas, status `aktif/ditunda/selesai/diarsipkan`, soft delete).
- Hirarki: `Tujuan > Tahap > Topik > Sub-tugas`.
- **Sub-tugas default:** Setiap topik baru (atau hasil import) yang belum memiliki sub-tugas otomatis dibuatkan satu sub-tugas default dengan judul sama persis dengan judul topik tersebut.
- **Tampilan Roadmap (`/goals/{goal}`):** Menampilkan daftar Tahap dan Topik. Tombol pada setiap topik hanya **Buka**. Tidak ada tombol `Mulai`, `Lanjutkan`, atau `History` di halaman roadmap.
- **Tampilan Detail Topik (`/topics/{topic}`):** Hanya menampilkan daftar sub-tugas milik topik tersebut. Tombol aksi berada di tingkat sub-tugas sesuai statusnya.

**FR-A3 Status Sub-tugas, Aturan Terkunci, Auto-Complete, dan History**
- Status sub-tugas (`tasks.status`):
  - `belum`: tombol **Mulai**.
  - `dijeda` (memiliki progres sesi tersimpan): tombol **Lanjutkan** dan **History** (serta opsi **Buang progres** jika ada sesi tersimpan/autopause yang ingin dibatalkan sebelum diselesaikan).
  - `selesai`: **terkunci permanen**. Menampilkan ringkasan belajar (total waktu belajar, jumlah sesi, tanggal mulai & selesai, catatan, sumber belajar, refleksi) dan tombol **History**.
- **Aturan Terkunci Permanen:**
  - Sub-tugas berstatus `selesai` tidak memiliki tombol ubah, hapus, pindah, atau batalkan selesai. Judulnya tidak bisa diubah, dihapus, atau dipindah.
  - Topik atau tahap yang berisi minimal satu sub-tugas `selesai` tidak bisa dihapus.
  - Data terkunci hanya dapat hilang jika **seluruh tujuan dihapus** (wajib konfirmasi mengetik persis nama tujuan) atau **akun dihapus**.
- **Auto-Complete:**
  - Topik otomatis berstatus `selesai` (`completed_at` terisi) jika seluruh sub-tugasnya berstatus `selesai`.
  - Tahap otomatis selesai jika seluruh topiknya berstatus `selesai`.
- **History (`/tasks/{task}/history`):** Menampilkan seluruh riwayat sesi sub-tugas tersebut (tanggal, jam mulai & selesai, durasi belajar, durasi istirahat, catatan, refleksi) secara permanen.

**FR-A4 Mode Fokus & Manajemen Sesi Belajar**
- Muncul saat pengguna menekan **Mulai** atau **Lanjutkan** pada sub-tugas.
- **Satu sesi aktif per pengguna:** Jika pengguna mencoba memulai sub-tugas lain saat masih ada sesi `running`/`on_break`, sistem menolak dengan pesan jelas dan mengarahkan untuk menyimpan/menyelesaikan sesi aktif terlebih dahulu.
- **Timer berbasis server:** Durasi belajar dihitung dari timestamp server (`started_at`, `paused_at`, `paused_seconds`, `ended_at`), bukan hitungan klien semata, sehingga tetap akurat setelah halaman dimuat ulang.
- **Istirahat & Lanjut:** Tombol **Istirahat** menjeda timer dan mulai mencatat durasi istirahat terpisah (tidak dihitung sebagai waktu belajar). Saat istirahat, tombol berubah menjadi **Lanjut**.
- **Sumber Belajar & Catatan di Mode Fokus:** Form tambah/lihat **Sumber belajar** (judul, jenis, URL `http`/`https`) dan **Catatan** tersedia langsung di halaman Mode Fokus, tersimpan per sub-tugas (`task_id`) dan dikaitkan dengan sesi aktif (`study_session_id`).
- **Tombol Selesai:** Menyelesaikan sesi & sub-tugas, mengunci sub-tugas secara permanen, menghitung durasi akhir di server, memperbarui `daily_activities`, lalu menampilkan isian refleksi opsional (*"Apa yang kamu pelajari?"*, 1–2 kalimat) diikuti ringkasan sesi. Jika ini sub-tugas pertama yang selesai pada hari tersebut (zona waktu user), tampilkan animasi **streak menyala**.
- **Tidak ada pencatatan sesi manual:** Semua sesi hanya tercatat melalui alur `Mulai` atau `Lanjutkan`.

**FR-A5 Penanganan Keluar Saat Sesi Berjalan**
- **Pindah halaman di dalam web:** Muncul modal *"Simpan progres ini?"* dengan 3 tombol:
  1. **Simpan dan keluar:** sesi dijeda & disimpan (durasi aktif, istirahat, catatan, sumber belajar), status sub-tugas menjadi `dijeda` (tombol menjadi `Lanjutkan` + `History`).
  2. **Keluar tanpa menyimpan:** seluruh bagian yang belum disimpan pada sesi ini dibuang (waktu sesi ini, serta catatan dan sumber yang baru ditambahkan pada sesi ini), dan status sub-tugas kembali ke keadaan sebelum sesi dimulai (`belum` → tombol `Mulai`, atau `dijeda` → tombol `Lanjutkan`).
  3. **Batal:** menutup modal dan tetap berada di Mode Fokus.
- **Tutup tab, tutup browser, atau muat ulang:** Menampilkan peringatan bawaan browser (`beforeunload`). Klien mengirim **heartbeat** ke server tiap **30 detik**.
- **Autopause otomatis:** Perintah terjadwal `sessions:autopause` (berjalan tiap menit via scheduler) mendeteksi sesi berjalan tanpa heartbeat lebih dari **2 menit**, lalu otomatis menjeda dan menyimpan sesi tersebut sampai waktu `last_heartbeat_at`. Saat pengguna kembali ke sub-tugas tersebut, tampil tombol **Lanjutkan** dan opsi **Buang progres** (untuk membuang sesi otomatis tersebut bila tidak diinginkan).

**FR-A6 Streak Global, Pet SVG/CSS, dan Kalender 12 Minggu**
- Satu **streak global** per akun (berlaku lintas semua tujuan), bergaya 10fingers/TikTok.
- **Syarat hari menyala:** Satu tanggal (berdasarkan `users.timezone`, pergantian hari tepat pukul `00:00`) menyala jika pengguna menyelesaikan minimal **1 sub-tugas** lewat alur sesi (`Mulai` → `Selesai`). Sesi yang hanya disimpan/dijeda tanpa menyelesaikan sub-tugas tetap mencatat waktu belajar tetapi **tidak** menyalakan streak.
- **Streak putus & rekor:** Jika satu hari penuh (00:00–23:59) tidak menyala dan bukan hari istirahat, streak putus pada pergantian ke hari berikutnya pukul `00:00`. Jika hari ini belum menyala tetapi kemarin menyala, angka streak tetap tampil dengan penanda *belum menyala hari ini*. Rekor streak terpanjang (`longest_streak`) selalu tersimpan permanen.
- **UI Pet (SVG/CSS murni, tanpa aset gambar eksternal, dilengkapi teks alternatif):**
  - **5 Tahap:** `telur` (0 hari), `anak` (1–6 hari), `remaja` (7–29 hari), `dewasa` (30–99 hari), `legendaris` (≥ 100 hari).
  - **4 Suasana:** `ceria` (dengan api menyala jika hari ini sudah menyala), `menunggu` (mengantuk jika hari ini belum menyala tetapi streak masih aktif), `tidur` (jika hari ini adalah hari istirahat), `sedih` (jika streak baru putus — kembali ke tahap telur sementara rekor tetap).
- **Halaman Streak (`/streak`):** Menampilkan pet besar, angka streak saat ini, rekor, kalender 12 minggu (penanda hari menyala, hari istirahat, hari kosong), kontrol Hari Istirahat, dan daftar Lencana. Pet dan streak juga tampil di **Dashboard**.

**FR-A7 Hari Istirahat**
- Pengguna dapat menandai **hari ini** atau **hari mendatang** sebagai hari istirahat (tidak dapat memilih hari yang sudah lewat).
- **Kuota:** Maksimal **2 hari per minggu** (Senin sampai Minggu sesuai zona waktu pengguna). Sisa kuota tampil jelas di halaman Streak.
- **Perilaku:** Hari istirahat **tidak memutus** dan **tidak menambah** streak.
- **Batal & pemulihan kuota:** Hari istirahat dapat dibatalkan sebelum hari tersebut berakhir (sebelum 00:00 hari berikutnya). Jika pengguna tetap menyelesaikan sub-tugas pada hari yang ditandai istirahat, hari itu berubah menjadi **hari menyala** dan kuota hari istirahat minggu tersebut **dikembalikan**. Tampil jelas di kalender 12 minggu.

**FR-A8 Pengingat Web Push, PWA, dan Email Cadangan (Wajib)**
- Notifikasi ke HP dan laptop menggunakan **Web Push** (`minishlink/web-push`, VAPID di `.env`) dan **PWA** (`public/manifest.webmanifest`, `public/sw.js`), dengan **email** sebagai saluran cadangan.
- **Pengaturan Notifikasi (`/settings/notifications`):**
  - Saklar aktifkan notifikasi + alur permintaan izin browser + tombol **Kirim notifikasi uji**.
  - Panduan singkat pemasangan PWA (khususnya instruksi *Add to Home Screen* untuk iPhone/iOS Safari).
  - Jam pengingat belajar harian (default `19:00`, mengikuti zona waktu user).
  - Jam pengingat streak terancam (default `21:00`, hanya dikirim jika `streak > 0`, hari ini belum menyala, dan hari ini bukan hari istirahat).
  - Saklar email cadangan.
- **Pengiriman & Anti-ganda:** Dijalankan tiap menit oleh Laravel Scheduler (`reminders:send`). Setiap pengiriman dicatat di `notification_logs` agar tidak terkirim ganda pada tanggal yang sama. Subscription push yang kedaluwarsa (`404`/`410`) otomatis dihapus dari `push_subscriptions`.

**FR-A9 Lencana Streak**
- 8 tingkat lencana berdasarkan pencapaian streak: **3, 7, 14, 30, 60, 100, 200, dan 365 hari**.
- Diberikan otomatis tepat saat streak mencapai ambang tersebut, hanya diberikan sekali, tersimpan permanen di `user_badges` walau streak kemudian putus.
- Menampilkan notifikasi toast saat lencana baru diraih dan daftar lencana (terbuka & terkunci) di halaman Streak.

**FR-A10 Import Roadmap 4 Langkah**
- Sama dengan ketentuan format Markdown/teks tempel, CSV (template), dan JSON (maks 2 MB UTF-8, batas 20 tahap / 300 topik / 1.000 sub-tugas, netralisasi sel CSV `=`, `+`, `-`, `@`, validasi URL `http`/`https`, simpan satu transaksi, rate limit).
- **Tambahan wajib v2.0:** Topik hasil import yang tidak mencantumkan sub-tugas otomatis dibuatkan satu sub-tugas default bernama sama dengan topik tersebut.
- **Urungkan import:** Tidak boleh menghapus sub-tugas, topik, atau tahap yang sudah memiliki item berstatus `selesai` (terkunci).

---

### 2.3 Kebutuhan Fungsional — Paket B (Setelah Paket A Disetujui)

**FR-B1 Target Belajar (`/targets`)**
- Periode: `harian`, `mingguan`, `bulanan`, `tahunan` (mengikuti zona waktu pengguna).
- Metrik: `minutes` (menit belajar) atau `tasks` (jumlah sub-tugas selesai).
- Cakupan: global (semua tujuan) atau spesifik satu tujuan (`goal_id`).
- Sifat: berulang tiap periode (`is_recurring = true`) atau satu periode tertentu (`period_start` – `period_end`, mis. bulan ini saja). Judul opsional.
- Progres target berjalan tampil di halaman Target dan di Dashboard.

**FR-B2 Ringkasan Belajar (`/summary`)**
- 4 tab periode: **Hari ini**, **Minggu ini**, **Bulan ini**, **Tahun ini** (menggunakan `daily_activities` agar query cepat).
- Menampilkan: total waktu belajar, sub-tugas selesai, jumlah hari menyala, jumlah sesi, tujuan paling banyak dikerjakan, perbandingan persentase/selisih dengan periode sebelumnya, progres target periode tersebut, dan hari terbaik.
- Opsi **email ringkasan mingguan** di pengaturan (default mati), dikirim via perintah scheduler mingguan.

**FR-B3 Jurnal Otomatis (`/journal`)**
- Menampilkan timeline per tanggal yang menggabungkan refleksi dari tombol Selesai dengan entri otomatis sesi selesai (nama sub-tugas, tujuan, durasi belajar).
- Dilengkapi pencarian teks dan filter per tujuan.

**FR-B4 Ulasan / Flashcard (`/reviews`)**
- Kartu ulasan (`pertanyaan` dan `jawaban`) dapat dibuat langsung dari **Mode Fokus** maupun dari catatan.
- Jadwal ulang sederhana berbasis 5 interval tetap: **1, 3, 7, 14, 30 hari**.
- Halaman **Ulasan hari ini** menampilkan kartu jatuh tempo (`next_review_at <= today`), tombol balik kartu, dan 4 tombol penilaian:
  - **Lupa:** reset interval kembali ke **1 hari**.
  - **Sulit:** pertahankan atau mundur 1 tahap interval (minimal 1 hari).
  - **Baik:** naik 1 tahap interval berikutnya (`1 → 3 → 7 → 14 → 30`).
  - **Mudah:** lompat 2 tahap interval (maks 30 hari).
- **Penting:** Menyelesaikan ulasan **tidak menyalakan streak**. Tersedia opsi pengingat ulasan (default mati).

---

### 2.4 Model Data (Ringkas — Rincian di `docs/PLAN.md`)

- `users`: id, name, email, password, timezone (default `Asia/Jakarta`), terms_accepted_at, timestamps.
- `goals`: id, user_id, title, description, motivation, start_level, target_level, start_date, target_date, priority, status, timestamps, softDeletes.
- `stages`: id, goal_id, title, description, position, import_batch_id, timestamps.
- `topics`: id, stage_id, title, description, estimated_hours, due_date, difficulty, status, position, completed_at, import_batch_id, timestamps, softDeletes.
- `tasks`: id, topic_id, title, status (`belum`, `dijeda`, `selesai`), is_done, position, completed_at, import_batch_id, timestamps.
- `study_sessions`: id, user_id, goal_id, topic_id, task_id, status (`running`, `on_break`, `paused`, `completed`, `discarded`), started_at, ended_at, last_heartbeat_at, paused_at, paused_seconds, active_seconds, is_auto_paused, reflection, timestamps.
- `resources`: id, topic_id, task_id (nullable), study_session_id (nullable), title, type, url, is_done, timestamps.
- `notes`: id, topic_id, task_id (nullable), study_session_id (nullable), body, timestamps.
- `daily_activities`: id, user_id, goal_id (nullable), activity_date, minutes, tasks_completed, sessions_count, timestamps.
- `rest_days`: id, user_id, rest_date, status (`active`, `cancelled`, `converted_to_lit`), timestamps.
- `push_subscriptions`: id, user_id, endpoint, p256dh_key, auth_token, content_encoding, user_agent, timestamps.
- `notification_settings`: id, user_id, push_enabled, email_enabled, daily_reminder_time (`19:00`), streak_risk_time (`21:00`), weekly_summary_email (`false`), review_reminder_enabled (`false`), timestamps.
- `notification_logs`: id, user_id, type, channel, log_date, sent_at, status, timestamps.
- `user_badges`: id, user_id, badge_code, threshold_days, awarded_at, timestamps.
- `targets` *(Paket B)*: id, user_id, goal_id (nullable), title (nullable), period_type, metric_type, target_value, is_recurring, period_start, period_end, is_active, timestamps.
- `flashcards` *(Paket B)*: id, user_id, goal_id (nullable), topic_id (nullable), task_id (nullable), note_id (nullable), question, answer, interval_days, next_review_at, last_reviewed_at, reviews_count, timestamps.
- `import_batches`: id, user_id, goal_id, source_type, format, created_new_goal, stages_count, topics_count, tasks_count, warnings_count, status, timestamps.

---

### 2.5 Kriteria Penerimaan

**Paket A:**
- Pengguna dapat mendaftar (dengan persetujuan S&K), masuk, keluar, reset password, mengatur zona waktu, dan menghapus akun.
- Topik tanpa sub-tugas otomatis memiliki satu sub-tugas default (baik buat manual maupun import).
- Halaman roadmap tujuan hanya menampilkan tahap & topik dengan tombol `Buka`; Detail Topik hanya menampilkan daftar sub-tugas dengan tombol `Mulai`, `Lanjutkan` + `History`, atau status terkunci.
- Mode Fokus menghitung waktu dari timestamp server, mendukung `Istirahat`/`Lanjut`, `Selesai` + refleksi + animasi streak, Sumber belajar & Catatan, modal keluar 3 pilihan, `beforeunload`, heartbeat 30 detik, autopause > 2 menit + `Buang progres`, dan menolak sesi ganda.
- Sub-tugas selesai terkunci permanen; topik/tahap berisi item terkunci tidak bisa dihapus; hapus tujuan mewajibkan ketik nama tujuan persis.
- Streak global menyala saat ≥ 1 sub-tugas selesai lewat sesi, putus tepat 00:00 bila terlewat dan bukan hari istirahat; Pet SVG 5 tahap & 4 suasana, kalender 12 minggu, hari istirahat (kuota 2/minggu & pulih bila tetap menyala), serta 8 lencana permanen bekerja akurat.
- Pengingat Web Push/PWA + email cadangan bekerja sesuai jam zona waktu user, anti-ganda, dan menghapus subscription kedaluwarsa.
- Import roadmap 4 langkah berjalan dalam transaksi tunggal dan `Urungkan import` tidak menyentuh item terkunci.
- Otorisasi lintas akun ditolak (`403`), tampilan nyaman mulai 360 px hingga desktop, dan bebas N+1.

**Paket B:**
- Target mendukung semua periode (harian/mingguan/bulanan/tahunan), kedua metrik (menit/sub-tugas), global/per tujuan, berulang/sekali, dan tampil di Dashboard & halaman Target.
- Ringkasan 4 tab menampilkan seluruh metrik akurat beserta perbandingan periode sebelumnya dan opsi email ringkasan mingguan.
- Jurnal menampilkan refleksi & entri otomatis per tanggal dengan pencarian dan filter tujuan.
- Ulasan mendukung pembuatan kartu dari Mode Fokus/catatan, jadwal ulang `1/3/7/14/30` hari (`Lupa/Sulit/Baik/Mudah`), dan tidak menyalakan streak.
