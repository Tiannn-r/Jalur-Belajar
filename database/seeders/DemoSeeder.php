<?php

namespace Database\Seeders;

use App\Models\Flashcard;
use App\Models\Goal;
use App\Models\Note;
use App\Models\NotificationSetting;
use App\Models\Resource;
use App\Models\Stage;
use App\Models\StudySession;
use App\Models\Target;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Isi data contoh setara MockData Paket A untuk demo dan pengembangan lokal.
     * Memakai firstOrCreate / updateOrCreate agar aman bila dijalankan berulang kali.
     */
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'demo@jalurbelajar.test'],
            [
                'name' => 'Demo Pengguna',
                'password' => 'password',
                'timezone' => 'Asia/Jakarta',
                'email_verified_at' => now(),
                'terms_accepted_at' => now(),
            ]
        );

        NotificationSetting::firstOrCreate(
            ['user_id' => $user->id],
            [
                'push_enabled' => false,
                'email_enabled' => true,
                'daily_reminder_time' => '19:00',
                'streak_risk_time' => '21:00',
                'weekly_summary_email' => false,
                'review_reminder_enabled' => false,
            ]
        );

        $goal = Goal::firstOrCreate(
            [
                'user_id' => $user->id,
                'title' => 'Belajar Pengembangan Web dengan Laravel',
            ],
            [
                'description' => 'Mempelajari dasar web, PHP, hingga membangun aplikasi Laravel secara bertahap.',
                'motivation' => 'Ingin mampu membuat dan mengelola website sendiri dengan rapi.',
                'start_level' => 'Pemula',
                'target_level' => 'Menengah',
                'start_date' => now()->subDays(14)->toDateString(),
                'target_date' => now()->addMonths(3)->toDateString(),
                'priority' => 'tinggi',
                'status' => Goal::STATUS_AKTIF,
            ]
        );

        // Tahap 1 beserta topik-topiknya
        $stage1 = Stage::firstOrCreate(
            [
                'goal_id' => $goal->id,
                'title' => 'Tahap 1: Dasar Web dan PHP',
            ],
            [
                'description' => 'Memahami fondasi HTML, CSS, dan bahasa PHP sebelum masuk ke framework.',
                'position' => 1,
            ]
        );

        $topicHtml = Topic::firstOrCreate(
            [
                'stage_id' => $stage1->id,
                'title' => 'Struktur HTML Semantik',
            ],
            [
                'description' => 'Mengenal elemen header, nav, main, section, dan formulir dasar.',
                'estimated_hours' => 4.00,
                'due_date' => now()->subDays(3)->toDateString(),
                'difficulty' => 'mudah',
                'status' => Topic::STATUS_SELESAI,
                'position' => 1,
                'completed_at' => now()->subDays(3),
            ]
        );

        $topicTailwind = Topic::firstOrCreate(
            [
                'stage_id' => $stage1->id,
                'title' => 'Layout Responsif dengan Tailwind CSS',
            ],
            [
                'description' => 'Menerapkan desain mobile-first dengan flexbox, grid, dan spacing Tailwind.',
                'estimated_hours' => 6.50,
                'due_date' => now()->subDay()->toDateString(),
                'difficulty' => 'mudah',
                'status' => Topic::STATUS_SELESAI,
                'position' => 2,
                'completed_at' => now()->subDay(),
            ]
        );

        $topicPhp = Topic::firstOrCreate(
            [
                'stage_id' => $stage1->id,
                'title' => 'Dasar PHP Modern dan OOP',
            ],
            [
                'description' => 'Variabel, array, fungsi, class, namespace, dan Composer autoload.',
                'estimated_hours' => 10.00,
                'due_date' => now()->addDays(5)->toDateString(),
                'difficulty' => 'sedang',
                'status' => Topic::STATUS_SEDANG,
                'position' => 3,
                'completed_at' => null,
            ]
        );

        // Tahap 2 beserta topik-topiknya
        $stage2 = Stage::firstOrCreate(
            [
                'goal_id' => $goal->id,
                'title' => 'Tahap 2: Fondasi Laravel',
            ],
            [
                'description' => 'Mengenal alur kerja utama Laravel: routing, database, dan tampilan Blade.',
                'position' => 2,
            ]
        );

        $topicRouting = Topic::firstOrCreate(
            [
                'stage_id' => $stage2->id,
                'title' => 'Routing, Controller, dan Validasi',
            ],
            [
                'description' => 'Mengatur rute web, resource controller, dan FormRequest.',
                'estimated_hours' => 8.00,
                'due_date' => now()->addDays(14)->toDateString(),
                'difficulty' => 'sedang',
                'status' => Topic::STATUS_BELUM_MULAI,
                'position' => 1,
                'completed_at' => null,
            ]
        );

        $topicMigration = Topic::firstOrCreate(
            [
                'stage_id' => $stage2->id,
                'title' => 'Migration dan Relasi Eloquent',
            ],
            [
                'description' => 'Merancang tabel MySQL, relasi hasMany/belongsTo, dan eager loading.',
                'estimated_hours' => 9.00,
                'due_date' => now()->addDays(21)->toDateString(),
                'difficulty' => 'sedang',
                'status' => Topic::STATUS_BELUM_MULAI,
                'position' => 2,
                'completed_at' => null,
            ]
        );

        $topicBlade = Topic::firstOrCreate(
            [
                'stage_id' => $stage2->id,
                'title' => 'Blade Template dan Autentikasi Breeze',
            ],
            [
                'description' => 'Menyusun komponen Blade yang rapi dan membatasi akses dengan Policy.',
                'estimated_hours' => 6.00,
                'due_date' => now()->addDays(28)->toDateString(),
                'difficulty' => 'mudah',
                'status' => Topic::STATUS_BELUM_MULAI,
                'position' => 3,
                'completed_at' => null,
            ]
        );

        // Pastikan topik selesai memiliki sub-tugas default terkunci
        $taskHtml = Task::updateOrCreate(
            ['topic_id' => $topicHtml->id, 'title' => $topicHtml->title],
            [
                'status' => Task::STATUS_SELESAI,
                'is_done' => true,
                'position' => 1,
                'completed_at' => now()->subDays(3),
            ]
        );

        $taskTailwind = Task::updateOrCreate(
            ['topic_id' => $topicTailwind->id, 'title' => $topicTailwind->title],
            [
                'status' => Task::STATUS_SELESAI,
                'is_done' => true,
                'position' => 1,
                'completed_at' => now()->subDay(),
            ]
        );

        // Sub-tugas topik PHP: 1 selesai terkunci, 1 dijeda (autopause), 1 belum mulai
        $taskPhpDone = Task::updateOrCreate(
            ['topic_id' => $topicPhp->id, 'title' => 'Latihan membuat class dan method sederhana'],
            [
                'status' => Task::STATUS_SELESAI,
                'is_done' => true,
                'position' => 1,
                'completed_at' => now()->subDay(),
            ]
        );

        $taskPhpPaused = Task::updateOrCreate(
            ['topic_id' => $topicPhp->id, 'title' => 'Memahami namespace dan PSR-4 di Composer'],
            [
                'status' => Task::STATUS_DIJEDA,
                'is_done' => false,
                'position' => 2,
                'completed_at' => null,
            ]
        );

        Task::firstOrCreate(
            ['topic_id' => $topicPhp->id, 'title' => 'Latihan interface dan dependency injection'],
            [
                'status' => Task::STATUS_BELUM,
                'is_done' => false,
                'position' => 3,
                'completed_at' => null,
            ]
        );

        // Sub-tugas default untuk topik Tahap 2 yang belum mulai
        foreach ([$topicRouting, $topicMigration, $topicBlade] as $topic) {
            Task::firstOrCreate(
                ['topic_id' => $topic->id, 'title' => $topic->title],
                [
                    'status' => Task::STATUS_BELUM,
                    'is_done' => false,
                    'position' => 1,
                ]
            );
        }

        // Riwayat sesi untuk sub-tugas terkunci & sub-tugas dijeda (autopause)
        $sessionDone1 = StudySession::firstOrCreate(
            [
                'user_id' => $user->id,
                'task_id' => $taskPhpDone->id,
                'status' => StudySession::STATUS_PAUSED,
            ],
            [
                'goal_id' => $goal->id,
                'topic_id' => $topicPhp->id,
                'previous_task_status' => Task::STATUS_BELUM,
                'started_at' => now()->subDays(2)->setTime(19, 30),
                'ended_at' => now()->subDays(2)->setTime(19, 50),
                'last_heartbeat_at' => now()->subDays(2)->setTime(19, 50),
                'paused_seconds' => 0,
                'active_seconds' => 1200,
                'is_auto_paused' => false,
            ]
        );

        $sessionDone2 = StudySession::firstOrCreate(
            [
                'user_id' => $user->id,
                'task_id' => $taskPhpDone->id,
                'status' => StudySession::STATUS_COMPLETED,
            ],
            [
                'goal_id' => $goal->id,
                'topic_id' => $topicPhp->id,
                'previous_task_status' => Task::STATUS_DIJEDA,
                'started_at' => now()->subDay()->setTime(20, 0),
                'ended_at' => now()->subDay()->setTime(20, 30),
                'last_heartbeat_at' => now()->subDay()->setTime(20, 30),
                'paused_seconds' => 300,
                'active_seconds' => 1500,
                'is_auto_paused' => false,
                'reflection' => 'Memahami encapsulation dan constructor property promotion di PHP 8.',
            ]
        );

        $sessionPaused = StudySession::firstOrCreate(
            [
                'user_id' => $user->id,
                'task_id' => $taskPhpPaused->id,
                'status' => StudySession::STATUS_PAUSED,
            ],
            [
                'goal_id' => $goal->id,
                'topic_id' => $topicPhp->id,
                'previous_task_status' => Task::STATUS_BELUM,
                'started_at' => now()->subHours(3),
                'ended_at' => now()->subHours(3)->addMinutes(18),
                'last_heartbeat_at' => now()->subHours(3)->addMinutes(18),
                'paused_seconds' => 0,
                'active_seconds' => 1080,
                'is_auto_paused' => true,
            ]
        );

        // Sumber belajar & catatan yang terikat ke sub-tugas dan sesi
        Resource::updateOrCreate(
            ['topic_id' => $topicHtml->id, 'title' => 'Dokumentasi HTML MDN'],
            [
                'task_id' => $taskHtml->id,
                'type' => 'link',
                'url' => 'https://developer.mozilla.org/en-US/docs/Web/HTML',
                'is_done' => true,
            ]
        );

        Resource::updateOrCreate(
            ['topic_id' => $topicPhp->id, 'title' => 'Dokumentasi Resmi PHP'],
            [
                'task_id' => $taskPhpDone->id,
                'study_session_id' => $sessionDone2->id,
                'type' => 'link',
                'url' => 'https://www.php.net/manual/en/',
                'is_done' => false,
            ]
        );

        Resource::firstOrCreate(
            ['topic_id' => $topicPhp->id, 'title' => 'Spesifikasi PSR-4 Autoloader'],
            [
                'task_id' => $taskPhpPaused->id,
                'study_session_id' => $sessionPaused->id,
                'type' => 'link',
                'url' => 'https://www.php-fig.org/psr/psr-4/',
                'is_done' => false,
            ]
        );

        Note::updateOrCreate(
            ['topic_id' => $topicPhp->id, 'task_id' => $taskPhpDone->id],
            [
                'study_session_id' => $sessionDone2->id,
                'body' => 'Gunakan typed properties dan return type pada method agar kode PHP lebih mudah dibaca dan dicek.',
            ]
        );

        Note::firstOrCreate(
            ['topic_id' => $topicPhp->id, 'task_id' => $taskPhpPaused->id],
            [
                'study_session_id' => $sessionPaused->id,
                'body' => 'Autoload PSR-4 memetakan prefix namespace langsung ke folder di composer.json.',
            ]
        );

        // Pastikan aktivitas 90 hari, hari istirahat, dan lencana ikut terisi
        (new Activity90DaysSeeder())->run($user, $goal);

        // Contoh Target Paket B (harian, mingguan per tujuan, bulanan satu periode, tahunan)
        $today = now($user->effectiveTimezone());

        Target::firstOrCreate(
            ['user_id' => $user->id, 'title' => 'Belajar rutin tiap hari'],
            [
                'goal_id' => null,
                'period_type' => Target::PERIOD_DAILY,
                'metric_type' => Target::METRIC_MINUTES,
                'target_value' => 45,
                'is_recurring' => true,
                'is_active' => true,
            ]
        );

        Target::firstOrCreate(
            ['user_id' => $user->id, 'title' => 'Selesaikan 5 sub-tugas Laravel'],
            [
                'goal_id' => $goal->id,
                'period_type' => Target::PERIOD_WEEKLY,
                'metric_type' => Target::METRIC_TASKS,
                'target_value' => 5,
                'is_recurring' => true,
                'is_active' => true,
            ]
        );

        Target::firstOrCreate(
            ['user_id' => $user->id, 'title' => 'Sprint Bulan Ini'],
            [
                'goal_id' => null,
                'period_type' => Target::PERIOD_MONTHLY,
                'metric_type' => Target::METRIC_MINUTES,
                'target_value' => 900,
                'is_recurring' => false,
                'period_start' => $today->copy()->startOfMonth()->toDateString(),
                'period_end' => $today->copy()->endOfMonth()->toDateString(),
                'is_active' => true,
            ]
        );

        Target::firstOrCreate(
            ['user_id' => $user->id, 'title' => 'Target Tahunan'],
            [
                'goal_id' => null,
                'period_type' => Target::PERIOD_YEARLY,
                'metric_type' => Target::METRIC_TASKS,
                'target_value' => 120,
                'is_recurring' => true,
                'is_active' => true,
            ]
        );

        // Contoh Kartu Ulasan (Flashcards) jatuh tempo hari ini
        Flashcard::firstOrCreate(
            ['user_id' => $user->id, 'question' => 'Apa fungsi eager loading (with / withCount) di Laravel?'],
            [
                'goal_id' => $goal->id,
                'topic_id' => $topicMigration->id,
                'answer' => 'Mengambil relasi dalam jumlah query minimum agar terhindar dari masalah N+1 query.',
                'interval_days' => 1,
                'next_review_at' => $today->toDateString(),
            ]
        );

        Flashcard::firstOrCreate(
            ['user_id' => $user->id, 'question' => 'Bagaimana aturan dasar autoloading PSR-4 di Composer?'],
            [
                'goal_id' => $goal->id,
                'topic_id' => $topicPhp->id,
                'task_id' => $taskPhpPaused->id,
                'answer' => 'Prefix namespace dipetakan langsung ke direktori dasar sehingga nama class sesuai dengan path file.',
                'interval_days' => 3,
                'next_review_at' => $today->toDateString(),
            ]
        );

        Flashcard::firstOrCreate(
            ['user_id' => $user->id, 'question' => 'Mengapa constructor property promotion berguna di PHP 8?'],
            [
                'goal_id' => $goal->id,
                'topic_id' => $topicPhp->id,
                'task_id' => $taskPhpDone->id,
                'answer' => 'Mempersingkat deklarasi dan inisialisasi properti class langsung di parameter __construct().',
                'interval_days' => 7,
                'next_review_at' => $today->toDateString(),
            ]
        );
    }
}
