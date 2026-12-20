# JalurBelajar — Laporan Hasil Testing & Audit Performa (`docs/TEST-REPORT.md`)

**Tanggal Pengujian:** 20 Desember 2026  
**Lingkungan Uji:** PHP 8.5.11, Laravel 13.48.0, PHPUnit 12, SQLite `:memory:` (test suite) & MySQL lokal `jalurbelajar` (benchmark 90 hari).

---

## 1. Ringkasan Eksekusi Test Otomatis (`php artisan test`)

| Metrik | Hasil |
| --- | --- |
| **Total Test** | **63** |
| **Lulus (Passed)** | **63 (100%)** |
| **Gagal (Failed)** | **0** |
| **Error** | **0** |
| **Total Asersi** | **479** |
| **Durasi Total** | **5,20 detik** |

### Cakupan Suite Test
- **Unit (`tests/Unit/`):**
  - `StreakCalculatorTest`: hari berurutan, hari terlewat (14 Des kosong → putus tepat 15 Des 00:00), hari ini belum menyala tapi kemarin menyala, hari istirahat tidak memutus & tidak menambah, rekor, pergantian hari 23:59 → 00:00 `Asia/Jakarta`.
- **Feature — Paket A (`tests/Feature/`):**
  - `Auth/*` (`AuthenticationTest`, `RegistrationTest`, `EmailVerificationTest`, `PasswordConfirmationTest`, `PasswordResetTest`, `PasswordUpdateTest`): login, logout, registrasi + wajib centang `terms_accepted`, verifikasi email, reset sandi.
  - `ProfileTest`: ubah profil, zona waktu, dan hapus akun.
  - `AuthorizationTest` & `LockedItemsAndAuthorizationV2Test`: isolasi data lintas pengguna (tujuan, tahap, topik, sub-tugas, sesi, History, sumber, catatan, jurnal, flashcard, target, hari istirahat, push subscription, import batch) serta penegakan aturan **sub-tugas terkunci permanen** dan konfirmasi ketik persis nama tujuan.
  - `StudySessionFlowTest`: mulai, tolak sesi ganda (HTTP 409), istirahat & lanjut (durasi murni dihitung dari server), heartbeat, simpan & keluar (tidak menyalakan streak), keluar tanpa menyimpan dari `belum` maupun `dijeda` (buang catatan/sumber sesi & rollback status), `sessions:autopause` setelah >2 menit berhenti heartbeat, `discard-progress`, selesai + kunci + streak + auto-complete topik.
  - `RestDayServiceTest`: batas maks 2/minggu (Senin–Minggu), tolak tanggal lewat, batalkan, dan kuota kembali saat tetap menyelesaikan sub-tugas di hari istirahat.
  - `PetStateAndBadgeAwarderTest`: seluruh batas 5 tahap pet (`0, 1, 6, 7, 29, 30, 99, 100`), 4 suasana + teks alternatif, serta 8 lencana (`3, 7, 14, 30, 60, 100, 200, 365`) tidak diberikan dua kali dan permanen meski streak putus.
  - `ReminderServiceTest`: mock `WebPushSenderInterface`, hapus subscription kedaluwarsa, email cadangan (`Mail::fake()`), tidak terkirim jika sudah menyala atau hari istirahat, anti-ganda di `notification_logs`, dan evaluasi jam sesuai zona waktu (`Asia/Jakarta` vs `Asia/Jayapura`).
  - `RoadmapImportTest` & `RoadmapImportV2Test`: fixtures Markdown/CSV/JSON (`tests/Fixtures/import/`), batas maksimal 20 tahap, netralisasi sel CSV berbahaya (`=`, `+`, `-`, `@`), transaksi gagal (rollback), urungkan import tidak menyentuh item terkunci, serta rate limit `throttle:import` (HTTP 429).
  - `FoundationTest`, `FrontendPagesTest`, `ProgressAndCrudTest`, `EndToEndIntegrationTest`.
- **Feature — Paket B (`tests/Feature/`):**
  - `PaketBFeaturesTest`: Target (harian, mingguan per tujuan, bulanan satu periode, tahunan), Ringkasan (4 tab, perbandingan periode lalu, `top_goal`, `best_day`, serta perintah email `summaries:send-weekly` anti-ganda), Jurnal (grouping, pencarian, filter tujuan), dan Ulasan/Flashcard (`Lupa`, `Sulit`, `Baik`, `Mudah` pada interval `1, 3, 7, 14, 30` hari tanpa menyalakan streak).

---

## 2. Bug yang Ditemukan & Diperbaiki Selama Pengujian

1. **Fungsi SQL `NOW()` di migrasi `update_tasks_add_status_and_completed_at` gagal di SQLite:**
   - *Perbaikan:* Diganti ke standar ANSI SQL `CURRENT_TIMESTAMP` agar kompatibel lintas MySQL, MariaDB, dan SQLite.
2. **Validasi `DestroyGoalRequest` berjalan sebelum cek otorisasi (mengembalikan 302 alih-alih 403 untuk pengguna lain):**
   - *Perbaikan:* Menambahkan cek `$this->user()?->can('delete', $goal)` di `DestroyGoalRequest::authorize()`.
3. **Penolakan kepemilikan pada `destroy` Tahap, Topik, Sub-tugas, Sumber, dan Catatan mengembalikan 302 alih-alih 403:**
   - *Perbaikan:* Memisahkan pengecekan kepemilikan (`abort_unless(..., 403)`) dari pesan penolakan item terkunci milik pemilik sendiri (`back()->with('error', ...)`).
4. **Upsert & rentang tanggal `whereBetween` pada kolom bertipe `date` di SQLite (`'YYYY-MM-DD 00:00:00'`):**
   - *Perbaikan:* Mengubah kueri rentang tanggal & upsert pada `ActivityRecorder`, `Activity90DaysSeeder`, `SummaryService`, `TargetService`, `StreakQueryService`, dan `RestDayService` memakai `whereDate(...)` agar inklusif dan konsisten di MySQL maupun SQLite.
5. **Konversi zona waktu di `ActivityRecorder` menggunakan `->utc()` padahal database memakai `APP_TIMEZONE=Asia/Jakarta`:**
   - *Perbaikan:* Dikonversi ke `config('app.timezone')` sehingga sesi selesai pukul 22:00+ WIB tercatat di tanggal lokal yang benar.
6. **Ketidakcocokan format payload `ReorderStagesRequest` / `ReorderTopicsRequest` (`stage_ids` vs `stage_id` + `direction`):**
   - *Perbaikan:* Kedua FormRequest dan Controller kini mendukung kedua format (`stage_id`/`direction` untuk tombol naik-turun UI maupun `stage_ids` array).
7. **`ReminderService` memanggil `StreakQueryService::forUser()` tanpa meneruskan timestamp referensi:**
   - *Perbaikan:* Menambahkan parameter opsional `?Carbon $referenceNow` pada `StreakQueryService::forUser()` dan meneruskannya dari `ReminderService`.

---

## 3. Audit Performa & N+1 Query (Data Seeder 90 Hari di MySQL)

Diukur menggunakan data `DemoSeeder` + `Activity90DaysSeeder` (90 hari aktivitas, 2 tahap, 6 topik, sub-tugas lintas status, 4 target, 3 kartu ulasan):

| Halaman | HTTP | Jumlah Query SQL | Waktu Muat Lokal | Status N+1 |
| --- | --- | --- | --- | --- |
| **Dashboard** (`/dashboard`) | 200 | 18 | 69,1 ms | Bersih (O(1) eager load) |
| **Streak** (`/streak`) | 200 | 10 | 40,8 ms | Bersih (agregat 2 query) |
| **Ringkasan — Minggu ini** (`/summary?tab=week`) | 200 | 10 | 27,6 ms | Bersih (agregat `daily_activities`) |
| **Ringkasan — Tahun ini** (`/summary?tab=year`) | 200 | 9 | 28,5 ms | Bersih (agregat `daily_activities`) |
| **Jurnal** (`/journal`) | 200 | 8 | 18,1 ms | Bersih (eager load `task` & `goal`) |
| **Detail Topik** (`/topics/{topic}`) | 200 | 13 | 30,4 ms | Bersih (`with` + `withCount`) |

**Index Database Terverifikasi:** Seluruh kolom filter & pengelompokan utama telah memiliki index (`daily_activities(user_id, activity_date)`, `study_sessions(user_id, status)`, `study_sessions(status, last_heartbeat_at)`, `rest_days(user_id, status, rest_date)`, `tasks(topic_id, status)`, `targets(user_id, is_active, period_type)`, `flashcards(user_id, next_review_at)`, `notification_logs` unique anti-ganda). Tidak diperlukan index tambahan.

---

## 4. Item Tersisa (Uji Manual oleh Pemilik Proyek)
- Seluruh pengujian otomatis (**63/63 lulus**) dan audit query/performa telah selesai.
- Pengujian visual & perangkat fisik nyata (notifikasi push nyata di **HP Android Chrome**, **iPhone Safari PWA via Add to Home Screen**, serta inspeksi lintas browser fisik Chrome/Firefox/Safari/Edge pasca-deploy HTTPS di cPanel) tetap perlu dijalankan oleh pemilik proyek mengikuti panduan di `docs/TEST-CHECKLIST.md` dan `DEPLOY.md`.
