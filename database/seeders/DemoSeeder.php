<?php

namespace Database\Seeders;

use App\Models\Goal;
use App\Models\Note;
use App\Models\Resource;
use App\Models\Stage;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Isi data contoh untuk keperluan demo dan pengembangan lokal.
     * Memakai firstOrCreate agar aman bila seeder dijalankan lebih dari sekali.
     */
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'demo@jalurbelajar.test'],
            [
                'name' => 'Demo Pengguna',
                'password' => 'password',
                'email_verified_at' => now(),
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
                'start_date' => now()->subDays(7)->toDateString(),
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

        Topic::firstOrCreate(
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

        Topic::firstOrCreate(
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

        Topic::firstOrCreate(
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

        Topic::firstOrCreate(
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

        // Contoh sub-tugas, sumber belajar, dan catatan agar seluruh tabel ikut terisi
        Task::firstOrCreate(
            ['topic_id' => $topicPhp->id, 'title' => 'Latihan membuat class dan method sederhana'],
            ['is_done' => true, 'position' => 1]
        );

        Task::firstOrCreate(
            ['topic_id' => $topicPhp->id, 'title' => 'Memahami namespace dan PSR-4 di Composer'],
            ['is_done' => false, 'position' => 2]
        );

        Resource::firstOrCreate(
            ['topic_id' => $topicHtml->id, 'title' => 'Dokumentasi HTML MDN'],
            [
                'type' => 'link',
                'url' => 'https://developer.mozilla.org/en-US/docs/Web/HTML',
                'is_done' => true,
            ]
        );

        Resource::firstOrCreate(
            ['topic_id' => $topicPhp->id, 'title' => 'Dokumentasi Resmi PHP'],
            [
                'type' => 'link',
                'url' => 'https://www.php.net/manual/en/',
                'is_done' => false,
            ]
        );

        Note::firstOrCreate(
            ['topic_id' => $topicPhp->id],
            [
                'body' => 'Gunakan typed properties dan return type pada method agar kode PHP lebih mudah dibaca dan dicek.',
            ]
        );
    }
}
