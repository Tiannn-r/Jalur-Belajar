# JalurBelajar — Rencana Teknis (PLAN v2.0)

*Rujukan teknis bersama Tahap 2 (Frontend), Tahap 3 (Backend), Tahap 4 (Integrasi), Tahap 5 (Deployment), dan Tahap 6 (Testing). Terbagi jelas ke **Paket A (Wajib Dulu)** dan **Paket B (Setelah Paket A Disetujui)**.*

---

## 1. Sitemap, Wireframe Teks, dan Kondisi Layar (Kosong, Loading, Error)

### 1.1 Sitemap Navigasi

**Publik & Auth:**
- `/` — Halaman depan ringkas (`welcome`)
- `/login`, `/register` (dengan checkbox wajib persetujuan S&K), `/forgot-password`, `/reset-password/{token}`
- `/syarat-ketentuan` (`terms`), `/kebijakan-privasi` (`privacy`)
- Halaman error kustom: `403`, `404`, `500`

**Navigasi Sidebar Desktop / Drawer Mobile (Terautentikasi):**
- **Paket A:**
  - `Dashboard` (`/dashboard`)
  - `Roadmap` (`/goals`) → Detail Tujuan (`/goals/{goal}`) → Detail Topik (`/topics/{topic}`) → Mode Fokus (`/tasks/{task}/focus`) & History (`/tasks/{task}/history`)
  - `Streak` (`/streak`) — pet, kalender 12 minggu, hari istirahat, lencana
  - `Import` (`/import` → `/import/preview`)
  - `Pengaturan` (`/profile`) — **satu halaman terpadu tanpa submenu** berisi Profil & Zona Waktu, Notifikasi Web Push (saklar ON/OFF + petunjuk bila diblokir + uji notifikasi + panduan iPhone) & Jadwal Pengingat + Email Cadangan & Ringkasan Mingguan (`/settings/notifications` dialihkan ke `/profile#notifikasi`), Kata Sandi, dan Hapus Akun.
- **Paket B (ditambahkan ke sidebar setelah Paket A disetujui):**
  - `Target` (`/targets`)
  - `Ringkasan` (`/summary`)
  - `Jurnal` (`/journal`)
  - `Ulasan` (`/reviews`)

---

### 1.2 Wireframe Teks — Paket A

#### A. Dashboard (`/dashboard`)
```text
+-------------------------------------------------------------------+
| [Pet SVG + Api]  Streak: 7 hari (Rekor: 14)   [Status hari ini]   |
|  (Banner jika hari ini ditandai Hari Istirahat + tombol Batalkan) |
+-------------------------------------------------------------------+
| Lanjutkan belajar (muncul jika ada sesi running/dijeda)           |
|  Sub-tugas: Pahami Relasi Eloquent  [Lanjutkan]                   |
+-------------------------------------------------------------------+
| Mau belajar apa hari ini?                  [Import] [Tambah Tujuan]|
| +---------------------------------------------------------------+ |
| | Belajar Laravel 13           33% [====------]   2/6 topik     | |
| | Berikutnya: Migration & Eloquent                    [Buka]    | |
| +---------------------------------------------------------------+ |
| (Paket B: Progres Target aktif tampil di sini)                    |
+-------------------------------------------------------------------+
```
- **Kosong:** Ilustrasi/ikon sederhana *"Belum ada tujuan belajar"* + tombol `Buat Tujuan` dan `Import`; pet tetap tampil pada tahap `telur` (0 hari).
- **Loading:** Skeleton kartu tujuan dan bar progres (Alpine state saat aksi filter/refresh).
- **Error:** Flash banner merah di atas konten jika aksi gagal (misal gagal membatalkan hari istirahat).

#### B. Daftar Tujuan (`/goals`) & Form Tujuan (`/goals/create`, `/goals/{goal}/edit`)
- Kartu tujuan horizontal (mengacu pada `wireframe-roadmap.jpg`): aksen kiri, ikon inisial, judul, progress bar hijau, `X% selesai`, `Y dari Z topik`, tombol `Buka`, `Aktifkan`, dan hapus.
- **Modal Hapus Tujuan (Wajib Ketik Nama Tujuan):**
  ```text
  Hapus tujuan permanen?
  Semua tahap, topik, dan sub-tugas terkunci di dalam tujuan ini akan ikut dihapus.
  Ketik nama tujuan: "Belajar Laravel 13"
  [ input teks ]
  [Batal]  [Arsipkan]  [Hapus Permanen (aktif hanya jika teks cocok persis)]
  ```
- **Kosong:** *"Belum ada tujuan pada filter ini"* + tombol `Tambah Tujuan` dan `Import`.
- **Loading:** Tombol submit disabled dengan label `Menyimpan...`.
- **Error:** Pesan validasi merah tepat di bawah field terkait.

#### C. Detail Tujuan / Roadmap (`/goals/{goal}`)
```text
+-------------------------------------------------------------------+
| Belajar Laravel 13  [Aktif]                 [Import] [Ubah]       |
| Progres: 33% [====----------] (2/6 topik)          [Tambah Tahap] |
| (Banner Urungkan Import jika ada batch aktif)                     |
+-------------------------------------------------------------------+
| [1] Tahap 1: Dasar Web & PHP   (2/3 selesai)  [↑][↓] [+ Topik]    |
|  ● Struktur HTML Semantik          [Selesai]              [Buka]  |
|  ● Dasar PHP Modern                [Sedang]               [Buka]  |
|  ○ Routing & Controller            [Belum mulai]          [Buka]  |
+-------------------------------------------------------------------+
```
- **Aturan penting:** Hanya tombol `Buka` di baris topik (tidak ada `Mulai`, `Lanjutkan`, atau `History` di halaman roadmap). Tahap/topik yang memiliki sub-tugas `selesai` menampilkan penanda terkunci dan tidak menampilkan tombol hapus.
- **Kosong:** *"Belum ada tahap"* + tombol `Tambah Tahap`.
- **Error:** Flash message jelas jika mencoba menghapus tahap/topik berisi item terkunci (mis. *"Tahap ini tidak bisa dihapus karena memiliki sub-tugas yang sudah selesai."*).

#### D. Detail Topik (`/topics/{topic}`)
*Hanya menampilkan daftar sub-tugas milik topik ini (termasuk sub-tugas default jika topik dibuat tanpa sub-tugas).*
```text
+-------------------------------------------------------------------+
| Breadcrumb: Roadmap / Belajar Laravel / Tahap 1                   |
| Dasar PHP Modern      [Sedang]        1/3 sub-tugas selesai       |
| [Tambah Sub-tugas]                                                |
+-------------------------------------------------------------------+
| Daftar Sub-tugas:                                                 |
|                                                                   |
| 1. [✓ Terkunci] Latihan class & method                            |
|    Total: 45 mnt · 2 sesi · 18 Des - 19 Des                       |
|    Ringkasan: 2 catatan · 1 sumber · Refleksi: "Paham OOP dasar"  |
|                                                         [History] |
|                                                                   |
| 2. [Dijeda] Namespace & PSR-4                                     |
|    Tersimpan: 18 mnt (autopause)  [Buang progres] [History] [Lanjutkan] |
|                                                                   |
| 3. [Belum] Latihan interface                                      |
|                                                           [Mulai] |
+-------------------------------------------------------------------+
```
- **Aturan terkunci:** Baris `selesai` tidak memiliki tombol ubah judul, hapus, pindah, atau batal selesai.
- **Kosong:** Secara bisnis tidak pernah kosong karena topik baru otomatis diberi 1 sub-tugas default; tetap disiapkan fallback empty state bila diperlukan.
- **Error:** Banner peringatan jelas jika mencoba menekan `Mulai` padahal sudah ada sesi lain yang sedang berjalan (disertai tautan langsung ke sesi aktif tersebut).

#### E. Mode Fokus (`/tasks/{task}/focus`)
```text
+-------------------------------------------------------------------+
| [← Kembali (picu modal keluar)]         Mode Fokus · Sesi Aktif   |
| Sub-tugas: Namespace & PSR-4                                      |
| Topik: Dasar PHP Modern                                           |
+-------------------------------------------------------------------+
|                       00 : 24 : 15                                |
|              Status: Fokus berjalan (Istirahat: 05:00)            |
|        [ Istirahat / Lanjut ]        [ Selesai ]                  |
|            (Indikator heartbeat: Tersimpan 12 dtk lalu)           |
+-------------------------------------------------------------------+
| Sumber Belajar (Sesi ini)       | Catatan (Sesi ini)              |
| [Judul][Jenis][https://..][+]   | [Textarea catatan...   ][Simpan]|
| - PHP Docs (Link)               | - Catatan tersimpan di sesi ini |
| (Paket B: [+ Buat Kartu Ulasan])|                                 |
+-------------------------------------------------------------------+
```
- **Setelah klik `Selesai`:** Timer berhenti, sub-tugas terkunci permanen, tampil panel **Refleksi Opsional** (*"Apa yang kamu pelajari? (1–2 kalimat)"* + tombol `Simpan Refleksi` / `Lewati`) dan **Ringkasan Sesi** (durasi belajar, durasi istirahat, total waktu sub-tugas). Jika ini sub-tugas pertama yang selesai hari ini, jalankan **animasi streak menyala** (+ toast lencana jika meraih ambang baru).
- **Modal Keluar saat Sesi Berjalan (saat klik tautan di dalam web):**
  - Judul: *"Simpan progres ini?"*
  - 3 Tombol: `Simpan dan keluar`, `Keluar tanpa menyimpan`, `Batal`.
- **Tutup tab / muat ulang:** Dialog `beforeunload` bawaan browser.
- **Loading & Error:** Spinner kecil pada tombol aksi AJAX; banner error koneksi jika heartbeat gagal (dengan retry otomatis pada interval 30 detik berikutnya).

#### F. History Sub-tugas (`/tasks/{task}/history`)
- Menampilkan ringkasan total waktu belajar, jumlah sesi, status sub-tugas, dan daftar kronologis seluruh sesi (tanggal, jam mulai–selesai, durasi belajar, durasi istirahat, catatan sesi, sumber sesi, refleksi).
- **Kosong:** *"Belum ada riwayat sesi untuk sub-tugas ini."*

#### G. Halaman Streak (`/streak`)
```text
+-------------------------------------------------------------------+
| [Pet SVG Besar (dengan aria-label)]   Streak: 7 hari  | Rekor: 14 |
| Suasana: Ceria (Api menyala hari ini!)                            |
+-------------------------------------------------------------------+
| Hari Istirahat (Sisa kuota minggu ini: 1 dari 2)                  |
| [Pilih tanggal hari ini / mendatang] [Pakai Hari Istirahat]       |
| Terjadwal: 22 Des 2026 [Batalkan]                                 |
+-------------------------------------------------------------------+
| Kalender Aktivitas 12 Minggu (84 hari, grid 7x12)                 |
| [■ Menyala] [■ Istirahat] [□ Kosong]                              |
+-------------------------------------------------------------------+
| Lencana Streak (3, 7, 14, 30, 60, 100, 200, 365 hari)             |
| [✓ 3h] [✓ 7h] [✓ 14h] [🔒 30h] [🔒 60h] [🔒 100h] [🔒 200h] [🔒 365h] |
+-------------------------------------------------------------------+
```
- **Kosong (streak 0):** Pet `telur` dengan pesan *"Selesaikan 1 sub-tugas hari ini untuk menyalakan streak."*
- **Error:** Pesan jelas jika mencoba mengambil hari istirahat untuk tanggal lewat atau saat kuota minggu ini sudah habis (2/2).

#### H. Pengaturan Notifikasi (`/settings/notifications`)
- Saklar **Aktifkan Web Push** + tombol `Minta Izin Browser` & `Kirim Notifikasi Uji`.
- Panduan ringkas PWA di iPhone (*"Di iPhone: buka lewat Safari → tombol Bagikan → Tambah ke Layar Utama (Add to Home Screen), lalu buka dari ikon aplikasi."*).
- Input jam **Pengingat Belajar Harian** (default `19:00`).
- Input jam **Pengingat Streak Terancam** (default `21:00`).
- Saklar **Email Cadangan**.
- (Paket B: saklar **Email Ringkasan Mingguan** & **Pengingat Ulasan**.)
- **Error:** Peringatan jika browser tidak mendukung Web Push, izin ditolak (`denied`), atau bukan HTTPS (kecuali `localhost`).

#### I. Wizard Import 4 Langkah (`/import`, `/import/preview`), Syarat & Ketentuan, Kebijakan Privasi, dan Halaman Error (`403`, `404`, `500`)
- Wizard 4 langkah: Pilih sumber (`Unggah File` / `Tempel Teks` + unduh template CSV/JSON/MD) → Masukkan data → Pratinjau pohon + info otomatis sub-tugas default + peringatan/kesalahan per baris → Simpan.
- Halaman error `403` (*Akses ditolak*), `404` (*Halaman tidak ditemukan*), `500` (*Terjadi gangguan sistem*) dengan tombol kembali ke Dashboard.

---

### 1.3 Wireframe Teks — Paket B (Setelah Paket A Disetujui)

- **Target (`/targets`):** Daftar kartu target dikelompokkan per periode (`Harian`, `Mingguan`, `Bulanan`, `Tahunan`), bar/cincin progres, lencana berulang/sekali, tombol `Tambah Target`, `Ubah`, `Hapus`. Empty state: *"Belum ada target belajar."*
- **Ringkasan (`/summary`):** 4 tab (`Hari ini`, `Minggu ini`, `Bulan ini`, `Tahun ini`), kartu metrik (total waktu, sub-tugas selesai, hari menyala, jumlah sesi), kartu perbandingan dengan periode sebelumnya (`+15%` / `-5%`), tujuan terbanyak, hari terbaik, dan progres target periode tersebut.
- **Jurnal (`/journal`):** Filter tujuan + kotak pencarian, diikuti timeline dikelompokkan per tanggal berisi kartu refleksi & entri otomatis sesi selesai (judul sub-tugas, tujuan, durasi).
- **Ulasan (`/reviews`):** Counter antrean hari ini (`3/10 kartu`), kartu flashcard (depan: pertanyaan → klik **Lihat Jawaban** → belakang: jawaban), dan 4 tombol penilaian (`Lupa · 1h`, `Sulit`, `Baik`, `Mudah`) dengan keterangan bahwa ulasan tidak menyalakan streak. Empty state: *"Semua ulasan hari ini selesai."*

---

## 2. Daftar Route Bernama (Web & Endpoint AJAX)

Seluruh route aplikasi (kecuali publik & auth) memakai middleware `['auth', 'verified']` dan otorisasi `Policy` per `user_id`.

### 2.1 Paket A — Web Routes
| Method | URI | Nama Route | Controller@Method |
| --- | --- | --- | --- |
| GET | `/` | `home` | Halaman depan |
| GET | `/syarat-ketentuan` | `terms` | Syarat & Ketentuan |
| GET | `/kebijakan-privasi` | `privacy` | Kebijakan Privasi |
| GET | `/dashboard` | `dashboard` | `DashboardController@index` |
| GET | `/goals` | `goals.index` | `GoalController@index` |
| GET | `/goals/create` | `goals.create` | `GoalController@create` |
| POST | `/goals` | `goals.store` | `GoalController@store` |
| GET | `/goals/{goal}` | `goals.show` | `GoalController@show` |
| GET | `/goals/{goal}/edit` | `goals.edit` | `GoalController@edit` |
| PATCH | `/goals/{goal}` | `goals.update` | `GoalController@update` |
| PATCH | `/goals/{goal}/status` | `goals.status` | `GoalController@updateStatus` |
| DELETE | `/goals/{goal}` | `goals.destroy` | `GoalController@destroy` *(wajib `confirm_title`)* |
| POST | `/goals/{goal}/stages` | `stages.store` | `StageController@store` |
| PATCH | `/goals/{goal}/stages/reorder` | `stages.reorder` | `StageController@reorder` |
| PATCH | `/stages/{stage}` | `stages.update` | `StageController@update` |
| DELETE | `/stages/{stage}` | `stages.destroy` | `StageController@destroy` *(ditolak jika ada item terkunci)* |
| POST | `/stages/{stage}/topics` | `topics.store` | `TopicController@store` *(auto buat 1 sub-tugas default)* |
| PATCH | `/stages/{stage}/topics/reorder` | `topics.reorder` | `TopicController@reorder` |
| GET | `/topics/{topic}` | `topics.show` | `TopicController@show` *(daftar sub-tugas saja)* |
| PATCH | `/topics/{topic}` | `topics.update` | `TopicController@update` |
| DELETE | `/topics/{topic}` | `topics.destroy` | `TopicController@destroy` *(ditolak jika ada item terkunci)* |
| POST | `/topics/{topic}/tasks` | `tasks.store` | `TaskController@store` |
| PATCH | `/topics/{topic}/tasks/reorder` | `tasks.reorder` | `TaskController@reorder` |
| PATCH | `/tasks/{task}` | `tasks.update` | `TaskController@update` *(ditolak jika `selesai`)* |
| DELETE | `/tasks/{task}` | `tasks.destroy` | `TaskController@destroy` *(ditolak jika `selesai`)* |
| GET | `/tasks/{task}/focus` | `focus.show` | `FocusSessionController@show` |
| GET | `/tasks/{task}/history` | `tasks.history` | `TaskHistoryController@index` |
| GET | `/streak` | `streak.index` | `StreakController@index` |
| POST | `/rest-days` | `rest-days.store` | `RestDayController@store` |
| DELETE | `/rest-days/{restDay}` | `rest-days.destroy` | `RestDayController@destroy` |
| GET | `/settings/notifications` | `notifications.edit` | `NotificationSettingController@edit` |
| PATCH | `/settings/notifications` | `notifications.update` | `NotificationSettingController@update` |
| GET | `/import` | `import.index` | `ImportController@index` |
| GET | `/import/preview` | `import.preview` | `ImportController@showPreview` |
| POST | `/import/preview` | `import.preview.store` | `ImportController@preview` (`throttle:import`) |
| POST | `/import/commit` | `import.commit` | `ImportController@commit` (`throttle:import`) |
| POST | `/import/{importBatch}/undo` | `import.undo` | `ImportController@undo` *(tidak hapus item terkunci)* |
| GET | `/import/template/{format}` | `import.template` | `ImportController@template` |
| GET/PATCH/DELETE | `/profile` | `profile.edit/update/destroy` | `ProfileController` *(termasuk `timezone`)* |

### 2.2 Paket A — Endpoint AJAX (JSON, dilindungi `auth`, `verified`, CSRF)
| Method | URI | Nama Route | Fungsi |
| --- | --- | --- | --- |
| POST | `/tasks/{task}/sessions/start` | `sessions.start` | Mulai / lanjutkan sesi fokus (tolak `409` jika ada sesi lain berjalan) |
| POST | `/sessions/{session}/break` | `sessions.break` | Tekan tombol `Istirahat` (catat `paused_at`) |
| POST | `/sessions/{session}/resume` | `sessions.resume` | Tekan tombol `Lanjut` dari istirahat (akumulasi `paused_seconds`) |
| POST | `/sessions/{session}/heartbeat` | `sessions.heartbeat` | Heartbeat tiap 30 detik (update `last_heartbeat_at`, kembalikan `active_seconds` server) |
| POST | `/sessions/{session}/save-exit` | `sessions.save-exit` | Modal keluar: simpan & jeda sesi (`status = paused`, task `dijeda`) |
| POST | `/sessions/{session}/discard-exit` | `sessions.discard-exit` | Modal keluar: buang sesi, catatan & sumber sesi ini, kembalikan status task sebelumnya |
| POST | `/sessions/{session}/finish` | `sessions.finish` | Tombol `Selesai`: kunci sub-tugas, hitung durasi server, update aktivitas/streak/lencana |
| PATCH | `/sessions/{session}/reflection` | `sessions.reflection` | Simpan refleksi opsional setelah selesai |
| POST | `/tasks/{task}/discard-progress` | `tasks.discard-progress` | Opsi `Buang progres` pada sub-tugas `dijeda` (hasil autopause/simpan belum selesai) |
| POST | `/sessions/{session}/resources` | `sessions.resources.store` | Tambah sumber belajar pada sub-tugas & sesi berjalan |
| DELETE | `/resources/{resource}` | `resources.destroy` | Hapus sumber belajar (ditolak jika task sudah terkunci) |
| POST | `/sessions/{session}/notes` | `sessions.notes.store` | Tambah catatan pada sub-tugas & sesi berjalan |
| DELETE | `/notes/{note}` | `notes.destroy` | Hapus catatan (ditolak jika task sudah terkunci) |
| POST | `/push/subscriptions` | `push.subscribe` | Simpan/update Web Push subscription browser |
| DELETE | `/push/subscriptions` | `push.unsubscribe` | Hapus Web Push subscription saat nonaktif |
| POST | `/settings/notifications/test` | `notifications.test` | Kirim notifikasi uji (`throttle:5,1`) |

### 2.3 Paket B — Routes (Setelah Paket A Disetujui)
| Method | URI | Nama Route | Controller@Method |
| --- | --- | --- | --- |
| GET | `/targets` | `targets.index` | `TargetController@index` |
| POST | `/targets` | `targets.store` | `TargetController@store` |
| PATCH | `/targets/{target}` | `targets.update` | `TargetController@update` |
| DELETE | `/targets/{target}` | `targets.destroy` | `TargetController@destroy` |
| GET | `/summary` | `summary.index` | `SummaryController@index` (`?tab=today|week|month|year`) |
| GET | `/journal` | `journal.index` | `JournalController@index` (`?q=&goal_id=`) |
| GET | `/reviews` | `reviews.index` | `FlashcardController@index` |
| POST | `/flashcards` | `flashcards.store` | `FlashcardController@store` *(bisa dari Mode Fokus / catatan, JSON atau form)* |
| PATCH | `/flashcards/{flashcard}` | `flashcards.update` | `FlashcardController@update` |
| DELETE | `/flashcards/{flashcard}` | `flashcards.destroy` | `FlashcardController@destroy` |
| POST | `/reviews/{flashcard}/rate` | `reviews.rate` | `FlashcardController@rate` (`lupa|sulit|baik|mudah`) |

---

## 3. Kontrak Data per View (Contoh JSON)

`app/Support/MockData.php` (Tahap 2) dan Controller (Tahap 3–4) **wajib** memakai bentuk struktur yang sama persis di bawah ini.

### 3.1 `dashboard` (Paket A + slot opsional Paket B)
```json
{
  "streak": {
    "current": 7,
    "longest": 14,
    "is_lit_today": true,
    "status": "menyala",
    "is_rest_day_today": false,
    "today_rest_day_id": null,
    "pet": {
      "stage": "remaja",
      "mood": "ceria",
      "label": "Pet remaja ceria dengan api streak menyala 7 hari"
    }
  },
  "active_session": {
    "session_id": 42,
    "task_id": 12,
    "task_title": "Namespace dan PSR-4",
    "topic_title": "Dasar PHP Modern",
    "goal_title": "Belajar Laravel 13",
    "status": "running",
    "active_seconds": 1080
  },
  "paused_tasks": [
    {
      "task_id": 15,
      "title": "Routing Dasar",
      "topic_title": "Fondasi Laravel",
      "goal_title": "Belajar Laravel 13",
      "saved_minutes": 18,
      "is_auto_paused": true
    }
  ],
  "active_goals": [
    {
      "id": 1,
      "title": "Belajar Laravel 13",
      "status": "aktif",
      "progress_percent": 33,
      "completed_topics_count": 2,
      "topics_count": 6,
      "next_topic": {
        "id": 3,
        "title": "Dasar PHP Modern"
      }
    }
  ],
  "targets": []
}
```

### 3.2 `goals.show` (Roadmap Tujuan)
```json
{
  "goal": {
    "id": 1,
    "title": "Belajar Laravel 13",
    "description": "Kuasai fondasi Laravel hingga deploy.",
    "motivation": "Membangun aplikasi web sendiri.",
    "status": "aktif",
    "priority": "tinggi",
    "target_date": "2027-03-18",
    "progress_percent": 33,
    "completed_topics_count": 2,
    "topics_count": 6,
    "has_locked_items": true
  },
  "latest_import_batch": {
    "id": 4,
    "created_at_human": "20 Des 2026, 10:00 WIB"
  },
  "stages": [
    {
      "id": 1,
      "title": "Tahap 1: Dasar Web dan PHP",
      "position": 1,
      "is_completed": false,
      "has_locked_items": true,
      "completed_topics_count": 1,
      "topics_count": 2,
      "topics": [
        {
          "id": 1,
          "title": "HTML Semantik",
          "status": "selesai",
          "estimated_hours": 4.0,
          "due_date": "2026-12-18",
          "tasks_count": 1,
          "completed_tasks_count": 1,
          "has_locked_items": true
        }
      ]
    }
  ]
}
```

### 3.3 `topics.show` (Detail Topik — Daftar Sub-tugas Saja)
```json
{
  "topic": {
    "id": 3,
    "title": "Dasar PHP Modern",
    "status": "sedang",
    "stage": { "id": 1, "title": "Tahap 1: Dasar Web dan PHP" },
    "goal": { "id": 1, "title": "Belajar Laravel 13" },
    "has_locked_items": true
  },
  "active_session_task_id": null,
  "tasks": [
    {
      "id": 11,
      "title": "Latihan class dan method",
      "status": "selesai",
      "is_locked": true,
      "position": 1,
      "summary": {
        "total_active_seconds": 2700,
        "sessions_count": 2,
        "first_started_at": "18 Des 2026",
        "completed_at": "19 Des 2026",
        "notes_count": 2,
        "resources_count": 1,
        "reflection": "Memahami encapsulation dan constructor property promotion."
      }
    },
    {
      "id": 12,
      "title": "Namespace dan PSR-4",
      "status": "dijeda",
      "is_locked": false,
      "position": 2,
      "saved_active_seconds": 1080,
      "is_auto_paused": true
    },
    {
      "id": 13,
      "title": "Latihan interface",
      "status": "belum",
      "is_locked": false,
      "position": 3
    }
  ]
}
```

### 3.4 `focus.show` (Mode Fokus) & Respons AJAX Sesi
```json
{
  "task": {
    "id": 12,
    "title": "Namespace dan PSR-4",
    "status": "dijeda",
    "topic": { "id": 3, "title": "Dasar PHP Modern" },
    "goal": { "id": 1, "title": "Belajar Laravel 13" }
  },
  "session": {
    "id": 42,
    "status": "running",
    "started_at": "2026-12-20T19:00:00+07:00",
    "paused_at": null,
    "paused_seconds": 300,
    "prior_active_seconds": 1080,
    "server_now": "2026-12-20T19:24:15+07:00",
    "computed_active_seconds": 1155,
    "last_heartbeat_at": "2026-12-20T19:24:00+07:00"
  },
  "resources": [
    { "id": 5, "title": "PHP Manual PSR-4", "type": "link", "url": "https://www.php-fig.org/psr/psr-4/", "study_session_id": 42 }
  ],
  "notes": [
    { "id": 9, "body": "Autoload PSR-4 memetakan namespace ke folder.", "study_session_id": 42, "created_at_human": "19:15 WIB" }
  ]
}
```
Respons `POST /sessions/{session}/finish`:
```json
{
  "session_id": 42,
  "active_seconds": 1500,
  "paused_seconds": 300,
  "total_task_seconds": 2580,
  "streak_lit_now": true,
  "streak": { "current": 8, "longest": 14, "pet": { "stage": "remaja", "mood": "ceria" } },
  "new_badges": [{ "code": "streak_7", "label": "7 Hari Beruntun", "threshold_days": 7 }]
}
```

### 3.5 `tasks.history` (Riwayat Sub-tugas Permanen)
```json
{
  "task": {
    "id": 11,
    "title": "Latihan class dan method",
    "status": "selesai",
    "topic_title": "Dasar PHP Modern",
    "goal_title": "Belajar Laravel 13",
    "total_active_seconds": 2700,
    "total_paused_seconds": 300,
    "sessions_count": 2,
    "first_started_at": "18 Des 2026",
    "completed_at": "19 Des 2026"
  },
  "sessions": [
    {
      "id": 31,
      "date": "19 Des 2026",
      "started_time": "20:00",
      "ended_time": "20:30",
      "active_seconds": 1500,
      "paused_seconds": 300,
      "status": "completed",
      "reflection": "Memahami encapsulation dan typed properties.",
      "notes": [{ "id": 4, "body": "Gunakan readonly bila properti tidak berubah." }],
      "resources": [{ "id": 2, "title": "PHP OOP Docs", "type": "link", "url": "https://www.php.net/manual/en/language.oop5.php" }]
    }
  ]
}
```

### 3.6 `streak.index` (Halaman Streak, Kalender 12 Minggu, Hari Istirahat, Lencana)
```json
{
  "streak": {
    "current": 7,
    "longest": 14,
    "is_lit_today": true,
    "status": "menyala",
    "pet": {
      "stage": "remaja",
      "mood": "ceria",
      "label": "Pet remaja ceria, api streak menyala 7 hari"
    }
  },
  "rest_day": {
    "weekly_limit": 2,
    "used_this_week": 1,
    "remaining_this_week": 1,
    "upcoming": [{ "id": 3, "rest_date": "2026-12-22", "label": "Sel, 22 Des 2026" }]
  },
  "calendar_weeks": [
    [
      { "date": "2026-12-14", "state": "lit", "minutes": 45, "tasks_completed": 2 },
      { "date": "2026-12-15", "state": "rest", "minutes": 0, "tasks_completed": 0 },
      { "date": "2026-12-16", "state": "empty", "minutes": 0, "tasks_completed": 0 }
    ]
  ],
  "badges": [
    { "code": "streak_3", "threshold_days": 3, "label": "3 Hari", "unlocked": true, "awarded_at": "10 Des 2026" },
    { "code": "streak_7", "threshold_days": 7, "label": "7 Hari", "unlocked": true, "awarded_at": "14 Des 2026" },
    { "code": "streak_14", "threshold_days": 14, "label": "14 Hari", "unlocked": false, "awarded_at": null }
  ]
}
```

### 3.7 `notifications.edit` (Pengaturan Notifikasi)
```json
{
  "settings": {
    "push_enabled": true,
    "email_enabled": true,
    "daily_reminder_time": "19:00",
    "streak_risk_time": "21:00",
    "weekly_summary_email": false,
    "review_reminder_enabled": false
  },
  "vapid_public_key": "BEl62i...",
  "subscriptions_count": 1,
  "timezone": "Asia/Jakarta"
}
```

### 3.8 Kontrak Data Paket B (`targets.index`, `summary.index`, `journal.index`, `reviews.index`)
- **`targets.index`:** `{ "targets": [{ "id", "title", "period_type", "metric_type", "target_value", "current_value", "percent", "goal_title", "is_recurring", "period_label" }], "goals": [...] }`
- **`summary.index`:** `{ "tab": "week", "period_label": "14–20 Des 2026", "metrics": { "total_minutes", "tasks_completed", "lit_days", "sessions_count", "top_goal": { "title", "minutes" }, "best_day": { "date", "minutes" } }, "comparison": { "minutes_diff_percent", "tasks_diff" }, "targets": [...] }`
- **`journal.index`:** `{ "search": "", "selected_goal_id": null, "goals": [...], "days": [{ "date_label": "Minggu, 20 Des 2026", "entries": [{ "session_id", "task_title", "goal_title", "duration_minutes", "reflection", "completed_time" }] }] }`
- **`reviews.index`:** `{ "due_count": 5, "completed_today": 2, "cards": [{ "id", "question", "answer", "topic_title", "interval_days", "next_review_at" }] }`

---

## 4. ERD dan Skema Tabel Lengkap

### 4.1 Diagram Relasi (ERD)
```text
users (1) ──< goals (1) ──< stages (1) ──< topics (1) ──< tasks (1) ──< study_sessions
  │             │                             │             │                │
  │             │                             └──< resources / notes >───────┘
  │             └──< import_batches (referensi import_batch_id di stages, topics, tasks)
  ├──< daily_activities (per user_id, goal_id, activity_date)
  ├──< rest_days (unique user_id + rest_date)
  ├──< push_subscriptions
  ├──(1:1) notification_settings
  ├──< notification_logs (unique anti-ganda per user/type/channel/log_date)
  ├──< user_badges (unique user_id + badge_code)
  ├──< targets (Paket B)
  └──< flashcards (Paket B)
```

### 4.2 Spesifikasi Tabel (17 Tabel Domain + 3 Tabel Bawaan Laravel)

1. **`users`** *(update dari Breeze)*
   - Kolom tambahan: `timezone` (`string(64)`, default `'Asia/Jakarta'`), `terms_accepted_at` (`timestamp`, nullable).
2. **`goals`** *(sudah ada, dipertahankan)*
   - `id`, `user_id` (FK `users` cascade), `title` (`string`), `description` (`text`, nullable), `motivation` (`text`, nullable), `start_level` (`string(100)`, nullable), `target_level` (`string(100)`, nullable), `start_date` (`date`, nullable), `target_date` (`date`, nullable), `priority` (`string(20)`, default `'sedang'`), `status` (`string(20)`, default `'aktif'`), `timestamps`, `softDeletes`.
   - Index: `['user_id', 'status']`, `['user_id', 'target_date']`, `deleted_at`.
3. **`stages`** *(sudah ada)*
   - `id`, `goal_id` (FK `goals` cascade), `title` (`string`), `description` (`text`, nullable), `position` (`unsignedInteger`, default `0`), `import_batch_id` (FK `import_batches`, nullable `nullOnDelete`), `timestamps`.
   - Index: `['goal_id', 'position']`, `import_batch_id`.
4. **`topics`** *(sudah ada)*
   - `id`, `stage_id` (FK `stages` cascade), `title` (`string`), `description` (`text`, nullable), `estimated_hours` (`decimal(5,2)`, nullable), `due_date` (`date`, nullable), `difficulty` (`string(20)`, nullable), `status` (`string(20)`, default `'belum mulai'`), `position` (`unsignedInteger`, default `0`), `completed_at` (`timestamp`, nullable), `import_batch_id` (FK `import_batches`, nullable `nullOnDelete`), `timestamps`, `softDeletes`.
   - Index: `['stage_id', 'position']`, `['stage_id', 'status']`, `due_date`, `deleted_at`, `import_batch_id`.
5. **`tasks`** *(update kolom)*
   - `id`, `topic_id` (FK `topics` cascade), `title` (`string`), `status` (`string(20)`, default `'belum'` — nilai: `belum`, `dijeda`, `selesai`), `is_done` (`boolean`, default `false` — sinkron dengan `status === 'selesai'`), `position` (`unsignedInteger`, default `0`), `completed_at` (`timestamp`, nullable), `import_batch_id` (FK `import_batches`, nullable `nullOnDelete`), `timestamps`.
   - Index: `['topic_id', 'position']`, `['topic_id', 'status']`, `import_batch_id`.
6. **`study_sessions`** *(baru — Paket A)*
   - `id`, `user_id` (FK `users` cascade), `goal_id` (FK `goals` cascade), `topic_id` (FK `topics` cascade), `task_id` (FK `tasks` cascade), `status` (`string(20)` — `running`, `on_break`, `paused`, `completed`, `discarded`), `previous_task_status` (`string(20)`, default `'belum'` — untuk rollback saat *Keluar tanpa menyimpan*), `started_at` (`timestamp`), `ended_at` (`timestamp`, nullable), `last_heartbeat_at` (`timestamp`, nullable), `paused_at` (`timestamp`, nullable), `paused_seconds` (`unsignedInteger`, default `0`), `active_seconds` (`unsignedInteger`, default `0`), `is_auto_paused` (`boolean`, default `false`), `reflection` (`text`, nullable), `timestamps`.
   - Index: `['user_id', 'status']`, `['task_id', 'started_at']`, `['status', 'last_heartbeat_at']` (untuk query cepat `sessions:autopause`).
7. **`resources`** *(update kolom)*
   - `id`, `topic_id` (FK `topics` cascade), `task_id` (FK `tasks`, nullable `cascadeOnDelete`), `study_session_id` (FK `study_sessions`, nullable `nullOnDelete`), `title` (`string`), `type` (`string(30)`, default `'link'`), `url` (`string(2048)`, nullable), `is_done` (`boolean`, default `false`), `timestamps`.
   - Index: `['task_id', 'study_session_id']`, `['topic_id', 'is_done']`.
8. **`notes`** *(update kolom)*
   - `id`, `topic_id` (FK `topics` cascade), `task_id` (FK `tasks`, nullable `cascadeOnDelete`), `study_session_id` (FK `study_sessions`, nullable `nullOnDelete`), `body` (`longText`), `timestamps`.
   - Index: `['task_id', 'study_session_id']`, `['topic_id', 'updated_at']`.
9. **`daily_activities`** *(baru — Paket A)*
   - `id`, `user_id` (FK `users` cascade), `goal_id` (FK `goals` cascade), `activity_date` (`date` — tanggal lokal zona waktu user), `minutes` (`unsignedInteger`, default `0`), `tasks_completed` (`unsignedInteger`, default `0`), `sessions_count` (`unsignedInteger`, default `0`), `timestamps`.
   - Unique: `['user_id', 'goal_id', 'activity_date']`. Index: `['user_id', 'activity_date']`.
10. **`rest_days`** *(baru — Paket A)*
    - `id`, `user_id` (FK `users` cascade), `rest_date` (`date`), `status` (`string(25)`, default `'active'` — `active`, `cancelled`, `converted_to_lit`), `timestamps`.
    - Unique: `['user_id', 'rest_date']`. Index: `['user_id', 'status', 'rest_date']`.
11. **`push_subscriptions`** *(baru — Paket A)*
    - `id`, `user_id` (FK `users` cascade), `endpoint` (`string(512)`), `endpoint_hash` (`char(64)` — SHA-256 untuk unique index aman di MySQL utf8mb4), `p256dh_key` (`string(255)`), `auth_token` (`string(255)`), `content_encoding` (`string(32)`, default `'aesgcm'`), `user_agent` (`string(255)`, nullable), `timestamps`.
    - Unique: `['user_id', 'endpoint_hash']`.
12. **`notification_settings`** *(baru — Paket A)*
    - `id`, `user_id` (FK `users` cascade, unique), `push_enabled` (`boolean`, default `false`), `email_enabled` (`boolean`, default `true`), `daily_reminder_time` (`string(5)`, default `'19:00'`), `streak_risk_time` (`string(5)`, default `'21:00'`), `weekly_summary_email` (`boolean`, default `false`), `review_reminder_enabled` (`boolean`, default `false`), `timestamps`.
13. **`notification_logs`** *(baru — Paket A)*
    - `id`, `user_id` (FK `users` cascade), `type` (`string(40)` — `daily_reminder`, `streak_risk`, `weekly_summary`, `review_reminder`), `channel` (`string(20)` — `push`, `email`), `log_date` (`date`), `sent_at` (`timestamp`), `status` (`string(20)`, default `'sent'`), `timestamps`.
    - Unique: `['user_id', 'type', 'channel', 'log_date']` (jaminan anti-ganda di level database).
14. **`user_badges`** *(baru — Paket A)*
    - `id`, `user_id` (FK `users` cascade), `badge_code` (`string(30)` — `streak_3`, `streak_7`, `streak_14`, `streak_30`, `streak_60`, `streak_100`, `streak_200`, `streak_365`), `threshold_days` (`unsignedSmallInteger`), `awarded_at` (`timestamp`), `timestamps`.
    - Unique: `['user_id', 'badge_code']`.
15. **`import_batches`** *(sudah ada)*
    - `id`, `user_id`, `goal_id`, `source_type`, `format`, `created_new_goal`, `stages_count`, `topics_count`, `tasks_count`, `warnings_count`, `status`, `timestamps`.
16. **`targets`** *(baru — Paket B)*
    - `id`, `user_id` (FK `users` cascade), `goal_id` (FK `goals`, nullable `cascadeOnDelete`), `title` (`string(255)`, nullable), `period_type` (`string(20)` — `daily`, `weekly`, `monthly`, `yearly`), `metric_type` (`string(20)` — `minutes`, `tasks`), `target_value` (`unsignedInteger`), `is_recurring` (`boolean`, default `true`), `period_start` (`date`, nullable), `period_end` (`date`, nullable), `is_active` (`boolean`, default `true`), `timestamps`.
    - Index: `['user_id', 'is_active', 'period_type']`.
17. **`flashcards`** *(baru — Paket B)*
    - `id`, `user_id` (FK `users` cascade), `goal_id` (FK `goals`, nullable `nullOnDelete`), `topic_id` (FK `topics`, nullable `nullOnDelete`), `task_id` (FK `tasks`, nullable `nullOnDelete`), `note_id` (FK `notes`, nullable `nullOnDelete`), `question` (`text`), `answer` (`text`), `interval_days` (`unsignedSmallInteger`, default `1`), `next_review_at` (`date`), `last_reviewed_at` (`timestamp`, nullable), `reviews_count` (`unsignedInteger`, default `0`), `timestamps`.
    - Index: `['user_id', 'next_review_at']`.

*(Ditambah 3 tabel bawaan Laravel: `cache`, `jobs`, `sessions`.)*

---

## 5. Aturan Bisnis & Validasi Utama

1. **Sub-tugas Default:** Setiap kali `Topic` dibuat (manual lewat `TopicController@store` atau lewat `RoadmapImportService`), jika tidak memiliki sub-tugas, sistem langsung membuat 1 `Task` dengan `title = $topic->title`, `status = 'belum'`, `position = 1`.
2. **Aturan Terkunci Permanen:**
   - `Task` berstatus `selesai` (`is_done = true`) terkunci: Policy `update`/`delete` menolak (`false`), tidak bisa diubah judul, tidak bisa dipindah posisi, tidak bisa dibatalkan.
   - `Topic` yang memiliki `tasks()->where('status', 'selesai')->exists()` tidak bisa dihapus.
   - `Stage` yang memiliki minimal 1 `Topic` dengan item terkunci tidak bisa dihapus.
   - `RoadmapImportService::undo()` hanya menghapus item batch yang **belum terkunci**; jika batch memiliki item terkunci, item tersebut dipertahankan dan pengguna diberi pesan jelas.
   - `Goal` hanya bisa dihapus jika pengguna mengirimkan `confirm_title` yang persis sama dengan `$goal->title`.
3. **Perhitungan Waktu Sesi di Server (`StudySessionService`):**
   - Hanya boleh ada maksimal 1 sesi berstatus `running` atau `on_break` per `user_id`.
   - `active_seconds = max(0, ($endTimestamp - $startedAt) - $totalPausedSeconds)`.
   - Jika sedang `on_break`, saat `resume`/`save-exit`/`finish` selisih `now - paused_at` ditambahkan ke `paused_seconds` terlebih dahulu.
   - **Keluar tanpa menyimpan (`discard-exit`):** hapus seluruh `Note` dan `Resource` yang memiliki `study_session_id = $session->id`, ubah status sesi ke `discarded`, dan kembalikan `$task->status` ke `$session->previous_task_status` (`belum` atau `dijeda`).
   - **Autopause (`sessions:autopause`):** dijalankan tiap menit; untuk semua sesi `running`/`on_break` dengan `COALESCE(last_heartbeat_at, started_at) < now()->subMinutes(2)`, akhiri sesi pada timestamp `last_heartbeat_at`, hitung `active_seconds`, set `status = 'paused'`, `is_auto_paused = true`, set task `status = 'dijeda'`, dan perbarui `daily_activities`.
   - **Buang progres (`discard-progress`):** hanya berlaku jika task berstatus `dijeda` (belum `selesai`); membuang sesi `paused` terakhir (beserta catatan/sumber yang terkait sesi tersebut) dan mengembalikan status task ke `belum` jika tidak ada sesi tersimpan sebelumnya.
4. **Auto-Complete Topik & Tahap:**
   - Setelah sebuah `Task` diselesaikan: jika semua `Task` pada `Topic` induk berstatus `selesai`, ubah `Topic.status = 'selesai'` dan `completed_at = now()`.
   - Status selesai `Stage` dihitung otomatis (semua `Topic` aktifnya berstatus `selesai`).
5. **Algoritma `StreakCalculator` (Service Murni):**
   - Input: daftar tanggal menyala (`litDates`: tanggal pada `daily_activities` dengan `SUM(tasks_completed) >= 1`), daftar tanggal hari istirahat aktif (`restDates`), dan tanggal hari ini (`today` sesuai `users.timezone`).
   - `is_lit_today`: `in_array($today, $litDates)`.
   - Hitung `current`: mulai dari `$today` (jika menyala) atau mundur mulai `$yesterday` (jika hari ini belum menyala tetapi kemarin menyala atau hari istirahat yang terhubung ke hari menyala sebelumnya). Berjalan mundur hari demi hari: jika tanggal ada di `litDates` → `current++`; jika ada di `restDates` → lewati (tidak menambah, tidak memutus); selain itu → berhenti.
   - Jika hari ini bukan `lit` dan bukan `rest`, dan kemarin juga bukan `lit` dan bukan `rest` → `current = 0`, `status = 'putus'` (bila `longest > 0`) atau `'belum menyala'` (bila baru mulai).
   - Hitung `longest`: pindai seluruh rentang kronologis `litDates` dan `restDates` dengan aturan sama, ambil nilai maksimum.
6. **`RestDayService`:**
   - Minggu dihitung **Senin 00:00 sampai Minggu 23:59** pada `users.timezone`.
   - Tolak tanggal `< today` (sudah lewat).
   - Hitung `RestDay` berstatus `active` pada minggu yang memuat tanggal target; tolak jika sudah `>= 2`.
   - Pembatalan (`destroy`): hanya boleh jika `rest_date >= today` (sebelum hari itu berakhir).
   - Jika user menyelesaikan sub-tugas pada tanggal yang ada di `rest_days` berstatus `active`, ubah statusnya menjadi `converted_to_lit` sehingga hari itu menyala dan kuota minggu itu otomatis kembali (+1).
7. **`PetState`:**
   - Tahap: `0` → `telur`; `1..6` → `anak`; `7..29` → `remaja`; `30..99` → `dewasa`; `>=100` → `legendaris`.
   - Suasana: `tidur` jika hari ini `rest_day` aktif; `ceria` jika `is_lit_today`; `sedih` jika `status === 'putus'` (kembali ke `telur`, rekor tetap); `menunggu` jika `current > 0` dan hari ini belum menyala.
8. **`BadgeAwarder`:** Ambang `[3, 7, 14, 30, 60, 100, 200, 365]`; panggil `firstOrCreate` saat `current >= threshold`; mengembalikan daftar badge baru untuk toast.
9. **Pengingat (`reminders:send`):**
   - Dijalankan tiap menit oleh scheduler.
   - Konversi `now()` ke `users.timezone` tiap user yang mengaktifkan push atau email.
   - Jika jam `HH:MM` cocok dengan `daily_reminder_time` dan hari ini belum menyala & bukan hari istirahat & belum tercatat di `notification_logs` → kirim push (dan email bila aktif) lalu catat `notification_logs`.
   - Jika jam `HH:MM` cocok dengan `streak_risk_time` dan `streak.current > 0` dan hari ini belum menyala & bukan hari istirahat & belum tercatat di `notification_logs` → kirim peringatan streak terancam.
   - Jika push endpoint mengembalikan `404`/`410` (expired) → hapus baris `push_subscriptions` tersebut otomatis.
10. **Validasi Umum:** Semua FormRequest memakai pesan bahasa Indonesia; URL sumber belajar & import hanya menerima skema `http`/`https`; registrasi mewajibkan `terms_accepted` (`accepted`).

---

## 6. Urutan Pengerjaan & Checklist per Tahap (Paket A & Paket B)

### Tahap 1 — Perencanaan Teknis *(Tahap Ini)*
- [x] Perbarui `.agents/rules/jalurbelajar.md` (Gambaran & Standar kode v2.0).
- [x] Perbarui `docs/PRD.md` (v2.0: Paket A & B, hapus konsep lama).
- [x] Buat `docs/PLAN.md` lengkap (sitemap, wireframe, route + AJAX, kontrak JSON, ERD 19 tabel, aturan bisnis, checklist Paket A/B, asumsi).
- **Definisi Selesai:** Ketiga dokumen selaras 100% dengan spesifikasi A1–A9, B1–B4, dan poin C, serta disetujui pemilik proyek.

### Tahap 2 — Frontend dengan Data Tiruan (`MockData`)
**Paket A (wajib selesai & disetujui dulu):**
- [ ] Pastikan stack Laravel Breeze Blade + Tailwind + Alpine.js + `.env.example` + `npm run build` berjalan bersih.
- [ ] Buat `app/Support/MockData.php` sesuai persis kontrak JSON di Bagian 3 (mencakup semua kondisi: sub-tugas `belum`/`dijeda`/`selesai`, sesi berjalan, streak menyala/belum/putus, hari istirahat, pet 5 tahap, kalender 12 minggu, lencana sebagian terbuka).
- [ ] Buat `routes/mock.php` + `MockPageController` dan muat sementara dari `routes/web.php`.
- [ ] Buat komponen Blade reusable (navbar/sidebar, kartu tujuan, bar progres, badge status, timeline tahap, kartu topik, baris sub-tugas, modal konfirmasi + ketik nama tujuan, flash message, empty state, komponen **Pet SVG/CSS 5 tahap & 4 suasana**, lencana streak, kalender 12 minggu).
- [ ] Bangun seluruh halaman Paket A (Dashboard, Tujuan + form + detail roadmap, Detail Topik khusus daftar sub-tugas, Mode Fokus + timer Alpine + modal keluar 3 pilihan + `beforeunload` + heartbeat tiruan 30 dtk + animasi streak, History & ringkasan terkunci, Streak + Hari Istirahat, Pengaturan Notifikasi + panduan iPhone, Import 4 langkah, S&K, Privasi, Error 403/404/500) mobile-first (360 px–desktop) dengan kondisi kosong, loading, dan error.
- **Definisi Selesai Paket A:** Semua halaman Paket A dapat dibuka lewat daftar URL mock, responsif 360 px & desktop, `npm run build` sukses, dan disetujui pemilik proyek.

**Paket B (setelah Paket A disetujui):**
- [ ] Tambah data tiruan Paket B ke `MockData.php` dan route di `routes/mock.php`.
- [ ] Bangun halaman Target (+ blok progres target di Dashboard), Ringkasan (4 tab), Jurnal (timeline + pencarian + filter tujuan), dan Ulasan hari ini (+ tombol `Buat kartu` di Mode Fokus).
- **Definisi Selesai Paket B:** Semua halaman Paket B responsif, sesuai kontrak JSON, `npm run build` sukses, dan disetujui.

### Tahap 3 — Backend (`routes/app.php`, tanpa ubah view/mock)
**Paket A (wajib selesai & disetujui dulu):**
- [ ] Migration, model, relasi, index, factory, dan seeder demo + seeder aktivitas 90 hari.
- [ ] Policy seluruh model + aturan terkunci permanen + konfirmasi ketik nama tujuan.
- [ ] FormRequest berbahasa Indonesia (termasuk validasi URL `http`/`https`).
- [ ] Services: `StudySessionService`, perintah `sessions:autopause`, auto-complete & sub-tugas default, `ProgressCalculator`, `ActivityRecorder`, `StreakCalculator`, `RestDayService`, `PetState`, `BadgeAwarder`, Web Push (`minishlink/web-push` + VAPID + `manifest.webmanifest` + `sw.js`) & `reminders:send`, serta `RoadmapImportService` (Markdown/CSV/JSON + undo aman item terkunci).
- [ ] Seluruh Controller Paket A + pendaftaran di `routes/app.php` (belum dimuat `web.php`), plus hapus akun & `terms_accepted_at`.
- [ ] Verifikasi cepat (`tinker`, `route:list`, `schedule:list`) dan tulis `docs/BACKEND-NOTES.md`.
- **Definisi Selesai Paket A:** Seluruh route, service, scheduler, dan seeder terverifikasi tanpa error; `docs/BACKEND-NOTES.md` tertulis; disetujui pemilik proyek.

**Paket B (setelah Paket A disetujui):**
- [ ] Migration, model, Policy, FormRequest untuk `targets` dan `flashcards`.
- [ ] Services: `TargetService`, `SummaryService` (+ perintah email ringkasan mingguan), `JournalQuery`, `FlashcardService` (interval `1, 3, 7, 14, 30`).
- [ ] Controller & route Paket B di `routes/app.php` + pembaruan `docs/BACKEND-NOTES.md`.
- **Definisi Selesai Paket B:** Seluruh service & route Paket B terverifikasi cepat dan dicatat di `docs/BACKEND-NOTES.md`.

### Tahap 4 — Integrasi FE ke BE
**Paket A (wajib selesai & disetujui dulu):**
- [ ] `routes/web.php` memuat `routes/app.php`; hapus `routes/mock.php`, `MockPageController`, `MockData`.
- [ ] Sambungkan seluruh view, form, Roadmap, Detail Topik (aturan terkunci), Mode Fokus (AJAX timer, istirahat, heartbeat, modal keluar, `beforeunload`, autopause, buang progres), Dashboard, Streak (pet, kalender, hari istirahat, lencana, animasi), Pengaturan Notifikasi (SW + Push + Uji), Import end-to-end, S&K registrasi, dan hapus akun.
- [ ] Dengan konfirmasi pengguna, jalankan `migrate:fresh --seed` lokal, sediakan perintah simulasi tanggal lokal untuk uji pergantian hari/streak putus, dan telusuri alur penuh.
- **Definisi Selesai Paket A:** Seluruh alur Paket A bekerja nyata di lokal tanpa error dan disetujui pemilik proyek.

**Paket B (setelah Paket A disetujui):**
- [ ] Sambungkan Target (+ progres di Dashboard), Ringkasan 4 tab, Jurnal, dan Ulasan (+ Buat kartu di Mode Fokus) ke backend.
- **Definisi Selesai Paket B:** Seluruh fitur Paket B bekerja nyata di lokal.

### Tahap 5 — Deployment (cPanel / Shared Hosting)
- [ ] Buat `DEPLOY.md` langkah demi langkah pemula (PHP 8.4 + ekstensi `minishlink/web-push`, MySQL, struktur `public_html` + `sw.js`/`manifest.webmanifest` di akar domain, `.env` produksi + kunci VAPID, cron tiap menit `schedule:run`, HTTPS, backup, update & rollback).
- [ ] Build aset produksi (`npm run build`), verifikasi `.env.example` (termasuk variabel VAPID), pastikan nol rahasia di repo, dan tulis checklist smoke test + keamanan produksi.
- **Definisi Selesai:** Panduan deploy & paket produksi terverifikasi dan siap dijalankan pemilik proyek.

### Tahap 6 — Testing & Audit Kualitas
- [ ] Suite test otomatis lengkap (PHPUnit): Paket A (otorisasi, aturan terkunci, sesi & autopause, `StreakCalculator` 23:59→00:00, `RestDayService`, `PetState`, `BadgeAwarder`, pengingat + mock push, import + fixtures, auth & rate limit) dan Paket B (target, ringkasan, jurnal, flashcard).
- [ ] Buat `docs/TEST-CHECKLIST.md` (uji manual 360 px–desktop, aksesibilitas, lintas browser, notifikasi Android/iPhone PWA/laptop, dan checklist uji pasca-deploy).
- [ ] Audit N+1 & performa dengan data seeder 90 hari, tambah index jika perlu.
- [ ] Jalankan seluruh test, perbaiki bug, dan tulis `docs/TEST-REPORT.md`.
- **Definisi Selesai:** 100% test otomatis lulus, nol N+1 kritis, `TEST-CHECKLIST.md` dan `TEST-REPORT.md` selesai.

---

## 7. Daftar Asumsi & Pertanyaan untuk Pemilik Proyek

Sebelum masuk ke **Tahap 2 (Frontend Develop — Paket A)**, berikut asumsi yang dipakai di perencanaan ini (mohon koreksi jika ada yang berbeda):

1. **Proyek Laravel & Repo yang Sudah Ada:** Karena folder `Jalur Belajar` sudah berisi instalasi Laravel 13 + Breeze + repo GitHub `https://github.com/Tiannn-r/Jalur-Belajar.git`, pada Tahap 2 kita akan **meningkatkan proyek yang sudah ada** (menambahkan `MockData.php`, `routes/mock.php`, komponen & halaman baru v2.0) tanpa membuat proyek Laravel baru dari nol agar riwayat Git tidak hilang. Apakah ini sesuai?
2. **Aksi `Buang progres` pada Sub-tugas `dijeda`:** Diasumsikan `Buang progres` membuang **sesi dijeda terakhir** beserta catatan/sumber yang dibuat di sesi tersebut (dan mengembalikan status ke `belum` jika tidak ada sesi tersimpan lainnya), atau apakah Anda ingin `Buang progres` menghapus **seluruh** sesi dijeda pada sub-tugas itu?
3. **Target Hosting Deploy (cPanel vs InfinityFree):** Di prompt Tahap 5 disebut cPanel (PHP 8.4 + cron tiap menit), sementara sebelumnya Anda sempat menggunakan InfinityFree (yang tidak mendukung cron tiap menit bawaan). Pada Tahap 5 nanti `DEPLOY.md` akan fokus ke **cPanel (PHP 8.4 + cron tiap menit)** sesuai spesifikasi Tahap 5, dengan catatan singkat alternatif bila memakai shared hosting tanpa cron. Apakah sesuai?
4. **Tema Visual:** Tetap mempertahankan sistem desain bersih dari `wireframe-roadmap.jpg` + aturan `Concise UI` (sidebar kiri, kartu putih membulat, aksen coral WCAG AA `#B84A45`, hijau emerald untuk progres/selesai, Plus Jakarta Sans) sambil menambahkan gaya ilustrasi SVG hangat untuk Pet dan api Streak. Apakah setuju?

---

## 8. Catatan Penyelarasan Kontrak Data (Tahap 4)
- `streak.index`: menambahkan field `rest_day.today_date` (format `Y-m-d`) untuk atribut `min` input tanggal dan `calendar_weeks[*][*].label` (tanggal terformat Indonesia) untuk tooltip kalender.
- `focus.show`: menambahkan `will_light_streak_today`, `streak_current`, dan `streak_longest` agar tampilan awal selaras dengan payload respons `POST /sessions/{session}/finish`.
- `tasks.history`: menambahkan `task.is_locked` dan `task.goal_id` untuk badge status terkunci dan tautan navigasi.
- **Pembaruan Audit (21 Des 2026):**
  - Seluruh pengaturan pengguna disatukan ke satu halaman `/profile` tanpa submenu; `GET /settings/notifications` dialihkan (`302`) ke `/profile#notifikasi`.
  - Nilai batas & default sistem dipusatkan ke `config/jalurbelajar.php` (`session`, `rest_days`, `badges`, `reminders`, `import`, `flashcards`).
  - Pembuatan kartu ulasan (`POST /flashcards`) dapat dipicu langsung dari setiap catatan di Mode Fokus maupun History dengan `note_id`.
