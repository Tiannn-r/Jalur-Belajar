# JalurBelajar — Catatan Teknis Backend (`docs/BACKEND-NOTES.md`)

Dokumen ini merangkum arsitektur backend yang dibangun pada **Tahap 3** sesuai kontrak `docs/PLAN.md` dan `docs/PRD.md`.

---

## Bagian 1 — Paket A (Selesai & Terverifikasi Cepat)

### 1.1 Skema Database & Migrasi Inkremental
Seluruh migrasi baru ditambahkan secara inkremental di `database/migrations/` (tanpa merusak tabel lama):
- `2026_12_20_000001_add_timezone_and_terms_to_users_table`: kolom `timezone` (default `Asia/Jakarta`) dan `terms_accepted_at`.
- `2026_12_20_000002_update_tasks_add_status_and_completed_at`: kolom `status` (`belum`, `dijeda`, `selesai`), `completed_at`, index `['topic_id', 'status']`, dan sinkronisasi data lama (`is_done = true`).
- `2026_12_20_000003_create_study_sessions_table`: menyimpan siklus sesi fokus (`running`, `on_break`, `paused`, `completed`, `discarded`), `previous_task_status`, `started_at`, `ended_at`, `last_heartbeat_at`, `paused_at`, `paused_seconds`, `active_seconds`, `is_auto_paused`, `reflection`.
- `2026_12_20_000004_add_task_and_session_to_resources_and_notes`: relasi `task_id` dan `study_session_id` pada `resources` dan `notes`.
- `2026_12_20_000005_create_daily_activities_table`: agregat harian per `(user_id, goal_id, activity_date)` dalam zona waktu pengguna (`minutes`, `tasks_completed`, `sessions_count`).
- `2026_12_20_000006_create_rest_days_table`: jadwal hari istirahat (`active`, `cancelled`, `converted_to_lit`) dengan unique `(user_id, rest_date)`.
- `2026_12_20_000007_create_push_subscriptions_table`: langganan Web Push per perangkat dengan unique `(user_id, endpoint_hash)` (SHA-256 agar aman di MySQL `utf8mb4`).
- `2026_12_20_000008_create_notification_settings_table`: preferensi notifikasi per pengguna (jam pengingat harian, jam streak terancam, saklar push & email).
- `2026_12_20_000009_create_notification_logs_table`: log pengiriman dengan unique `(user_id, type, channel, log_date)` sebagai jaminan anti-ganda di level database.
- `2026_12_20_000010_create_user_badges_table`: lencana streak permanen dengan unique `(user_id, badge_code)`.

**Seeder:**
- `DemoSeeder`: akun `demo@jalurbelajar.test` (`password`), tujuan Laravel dengan 2 tahap & 6 topik, sub-tugas pada ketiga status (`selesai` terkunci, `dijeda` autopause, `belum`), riwayat sesi, sumber belajar, catatan, dan pengaturan notifikasi.
- `Activity90DaysSeeder`: dipanggil otomatis oleh `DemoSeeder`, mengisi 90 hari aktivitas dengan pola streak bervariasi (rekor 14 hari dengan 1 hari istirahat historis, streak aktif 7 hari menyala hingga hari ini, 1 hari istirahat terjadwal minggu ini, dan lencana `3`, `7`, `14` hari terbuka).

---

### 1.2 Otorisasi (Policy) & Aturan Terkunci Permanen
Seluruh Policy didaftarkan secara eksplisit di `app/Providers/AppServiceProvider.php`:
- `GoalPolicy`, `StagePolicy`, `TopicPolicy`, `TaskPolicy`, `ResourcePolicy`, `NotePolicy`, `ImportBatchPolicy`, `StudySessionPolicy`, `RestDayPolicy`, `PushSubscriptionPolicy`.
- **Aturan Terkunci:**
  - `Task` berstatus `selesai` (`isLocked() === true`) ditolak untuk `update`, `delete`, `reorder`, dan `focus`.
  - `Topic` dan `Stage` yang memuat minimal satu sub-tugas `selesai` ditolak untuk `delete` dengan pesan bahasa Indonesia yang jelas.
  - `Resource` dan `Note` yang terikat pada sub-tugas `selesai` ditolak untuk `update` dan `delete`.
  - Penghapusan `Goal` mewajibkan `DestroyGoalRequest` (`confirm_title` harus cocok persis dengan `$goal->title`).
  - `RoadmapImportService::undo()` hanya menghapus item batch yang **belum terkunci** dan melaporkan jumlah item terkunci yang dipertahankan.

---

### 1.3 Daftar Layanan Domain (`app/Services/`)
| Service | Tanggung Jawab Utama |
| --- | --- |
| `StudySessionService` | Siklus lengkap Mode Fokus: `start` (maks 1 sesi aktif per user, HTTP 409 jika bentrok), `break`, `resume`, `heartbeat`, `saveAndExit`, `discardAndExit` (hapus catatan & sumber sesi itu + rollback status task), `finish` (kunci sub-tugas, auto-complete topik, konversi hari istirahat, update `daily_activities`, streak, & lencana), `saveReflection`, `discardProgress`, dan `autoPauseStaleSessions` (>2 menit tanpa heartbeat). |
| `TopicTaskService` | Menjamin setiap topik tanpa sub-tugas otomatis mendapat 1 sub-tugas default bernama sama dengan topik (`ensureDefaultTask`), sinkronisasi status selesai topik otomatis (`syncTopicCompletion`), dan pengurutan sub-tugas aman item terkunci (`reorderTask`). |
| `ProgressCalculator` | Perhitungan progres tujuan/tahap/topik dan query Dashboard & Daftar Tujuan dengan eager loading (tanpa N+1). |
| `ActivityRecorder` | Hitung ulang `daily_activities` per user, tujuan, dan tanggal lokal (dengan konversi batas hari lokal ke `APP_TIMEZONE` database). |
| `StreakCalculator` | Service murni tanpa DB: menghitung `current`, `longest`, `is_lit_today`, `is_rest_day_today`, dan `status` (`menyala`, `belum menyala`, `istirahat`, `putus`). |
| `StreakQueryService` | Query hemat (2 query untuk ringkasan streak & 2 query untuk kalender 12 minggu) menggabungkan `StreakCalculator`, `PetState`, `RestDayService`, dan `BadgeAwarder`. |
| `RestDayService` | Kuota maks 2 hari/minggu (Senin–Minggu zona waktu user), tolak tanggal lewat, pembatalan sebelum hari berakhir, serta `convertIfRestDay` yang mengembalikan kuota bila sub-tugas tetap diselesaikan. |
| `PetState` | Resolusi 5 tahap evolusi (`telur`, `anak`, `remaja`, `dewasa`, `legendaris`) dan 4 suasana (`ceria`, `menunggu`, `tidur`, `sedih`) + label aksesibel bahasa Indonesia. |
| `BadgeAwarder` | Pemberian 8 lencana permanen (`3, 7, 14, 30, 60, 100, 200, 365` hari) via `firstOrCreate`. |
| `WebPushSenderInterface` & `WebPushSender` | Pengirim Web Push berbasis `minishlink/web-push` (`v11.0.1`) dengan kunci VAPID dari `config('services.webpush')`, dapat di-mock di test, dan otomatis menghapus subscription kedaluwarsa (`404`/`410`). |
| `ReminderService` & `StudyReminderMail` | Evaluasi pengingat harian & streak terancam tiap menit sesuai `users.timezone`, melewati hari menyala / hari istirahat, anti-ganda via `notification_logs`, plus fallback email dan `sendTest`. |
| `RoadmapImportParser` + `Import\{MarkdownParser,CsvParser,JsonParser}` | Parsing Markdown, CSV (dengan netralisasi sel berbahaya `=`, `+`, `-`, `@`), dan JSON; validasi UTF-8, URL `http`/`https`, dan batas item (20 tahap, 300 topik, 1.000 sub-tugas). |
| `RoadmapImportService` | Transaksi tunggal import + otomatis sub-tugas default + `undo()` yang melindungi item terkunci. |

---

### 1.4 PWA & Laravel Scheduler
- **PWA (`public/`):** `public/manifest.webmanifest` dan `public/sw.js` (event `push` dan `notificationclick`).
- **Scheduler (`routes/console.php`):**
  - `php artisan sessions:autopause` — setiap menit (`->everyMinute()->withoutOverlapping()`).
  - `php artisan reminders:send` — setiap menit (`->everyMinute()->withoutOverlapping()`).
- **Konfigurasi VAPID:** tersedia di `config/services.php` (`services.webpush`) dan placeholder di `.env.example` (`VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT`).

---

### 1.5 Route & Integrasi ke Tahap 4
- Seluruh route Paket A (Web & 16 Endpoint AJAX) telah didaftarkan di **`routes/app.php`**.
- Sesuai aturan Tahap 3, `routes/web.php`, `routes/mock.php`, dan seluruh file `resources/views/**` **belum diubah**.
- Pada **Tahap 4**, `routes/web.php` akan diarahkan untuk memuat `routes/app.php` dan file mock akan dibersihkan setelah seluruh halaman tersambung.

---

### 1.6 Catatan Verifikasi Cepat Paket A
- `php artisan migrate`: 10/10 migrasi sukses.
- `php artisan db:seed --class=DemoSeeder`: sukses (termasuk 90 hari aktivitas, hari istirahat, lencana).
- `php artisan schedule:list`: `sessions:autopause` dan `reminders:send` terdaftar tiap menit.
- Verifikasi CLI end-to-end (70+ asersi): seluruh route `routes/app.php`, streak demo (`7` / rekor `14`), `StreakCalculator`, `PetState`, `StudySessionService` (mulai, tolak sesi ganda, istirahat, lanjut, heartbeat, simpan-keluar, keluar tanpa menyimpan + rollback, buang progres, selesai + kunci + konversi hari istirahat + auto-complete topik), Policy item terkunci, serta `RoadmapImportService::undo()` aman item terkunci — **semua LULUS**.

---

## Bagian 2 — Paket B (Selesai & Terverifikasi Cepat)

### 2.1 Migrasi, Model, Factory, & Seeder Paket B
- `2026_12_20_000011_create_targets_table`: menyimpan target harian/mingguan/bulanan/tahunan (`period_type`), metrik `minutes`/`tasks`, global atau per `goal_id`, berulang (`is_recurring`) atau satu periode (`period_start`, `period_end`).
- `2026_12_20_000012_create_flashcards_table`: menyimpan kartu ulasan (`question`, `answer`, `interval_days`, `next_review_at`, `last_reviewed_at`, `reviews_count`, serta relasi opsional ke `goal_id`, `topic_id`, `task_id`, `note_id`).
- Model & Factory baru: `Target` (`TargetFactory`), `Flashcard` (`FlashcardFactory`), relasi `targets()` dan `flashcards()` pada `User`.
- `DemoSeeder` dilengkapi 4 contoh target aktif (harian, mingguan per tujuan, bulanan satu periode, tahunan) dan 3 kartu ulasan jatuh tempo hari ini.

### 2.2 Otorisasi & Validasi Paket B
- Policy: `TargetPolicy` dan `FlashcardPolicy` (didaftarkan di `AppServiceProvider`), membatasi seluruh aksi per `user_id`.
- FormRequest berbahasa Indonesia: `StoreTargetRequest`, `UpdateTargetRequest`, `StoreFlashcardRequest`, `UpdateFlashcardRequest`, `RateFlashcardRequest`.

### 2.3 Layanan Domain & Scheduler Paket B
| Service / Command | Tanggung Jawab Utama |
| --- | --- |
| `TargetService` | Pembuatan target (otomatis mengisi `period_start`/`period_end` untuk target satu periode), perhitungan progres periode berjalan dalam zona waktu pengguna dari 1 query `daily_activities` (bebas N+1, memakai `CASE` SQL lintas MySQL/SQLite). |
| `SummaryService` | Ringkasan 4 tab (`today`, `week`, `month`, `year`): total menit, sub-tugas selesai, hari menyala, jumlah sesi, tujuan terbanyak (`top_goal`), hari terbaik (`best_day`), perbandingan periode sebelumnya (`minutes_diff_percent`, `tasks_diff`), dan progres target periode terkait. |
| `SendWeeklySummaryCommand` (`summaries:send-weekly`) + `WeeklySummaryMail` | Dijadwalkan tiap jam (`->hourly()->withoutOverlapping()`), mengirim ringkasan pekan lalu setiap Senin pukul 07:00 zona waktu user hanya untuk pengguna yang mengaktifkan `weekly_summary_email`, dengan anti-ganda di `notification_logs` (`weekly_summary`). |
| `JournalQuery` | Mengambil sesi selesai (`StudySession::STATUS_COMPLETED`) dengan eager load `task` & `goal`, pencarian kata kunci (`reflection`, judul sub-tugas, judul tujuan), filter `goal_id`, dan pengelompokan timeline per tanggal lokal pengguna. |
| `FlashcardService` | Pembuatan kartu dari Mode Fokus / catatan, antrean ulasan hari ini (`dueQueueForUser`), jadwal ulang interval `[1, 3, 7, 14, 30]` hari (`lupa` → `1`, `sulit` → tetap, `baik` → +1 tingkat, `mudah` → +2 tingkat). Tidak menyentuh `daily_activities` dan tidak menyalakan streak. |
| Pengingat Ulasan Opsional (`ReminderService`) | Jika `review_reminder_enabled = true` dan ada kartu jatuh tempo hari ini, mengirim pengingat pada jam pengingat harian dengan anti-ganda `notification_logs` (`review_reminder`). |

### 2.4 Controller & Route Paket B (`routes/app.php`)
- Controller baru: `TargetController`, `SummaryController`, `JournalController`, `FlashcardController` (endpoint `store`, `update`, `destroy`, `rate` mendukung baik JSON AJAX maupun form redirect).
- `DashboardController` kini mengisi slot `targets` dari `TargetService::listForUser($user)`.
- Seluruh route Paket B terdaftar di `routes/app.php` (siap disambungkan ke `routes/web.php` pada Tahap 4).

### 2.5 Catatan Verifikasi Cepat Paket B
- 2/2 migrasi baru (`targets`, `flashcards`) sukses; `DemoSeeder` sukses.
- `php artisan schedule:list` menampilkan `sessions:autopause`, `reminders:send`, dan `summaries:send-weekly`.
- Verifikasi CLI Paket B: seluruh 11 route Paket B terdaftar, target (global, per tujuan, satu periode), summary 4 tab + perbandingan periode, jurnal (grouping, pencarian, filter), flashcard interval `1 → 3 → 14 → 14 → 1` tanpa menyalakan streak, dan Policy otorisasi — **semua LULUS**.
