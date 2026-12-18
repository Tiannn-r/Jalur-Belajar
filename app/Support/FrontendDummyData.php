<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Penyedia data contoh (dummy) untuk Tahap 2: Frontend Develop.
 * Bentuk properti objek sengaja dibuat sama dengan model Eloquent
 * agar mudah diganti data database nyata pada Tahap 4 (Integrasi FE ke BE).
 */
class FrontendDummyData
{
    /**
     * Daftar tujuan contoh lengkap dengan tahap, topik, dan hitungan progres.
     *
     * @return Collection<int, object>
     */
    public static function goals(): Collection
    {
        $goal1 = (object) [
            'id' => 1,
            'title' => 'Belajar Pengembangan Web dengan Laravel',
            'description' => 'Mempelajari dasar web, PHP modern, hingga membangun aplikasi Laravel yang siap dipakai di hosting cPanel.',
            'motivation' => 'Ingin mampu membuat dan merawat aplikasi web sendiri dengan struktur kode yang rapi.',
            'start_level' => 'Pemula',
            'target_level' => 'Menengah',
            'start_date' => '2026-12-11',
            'target_date' => '2027-03-18',
            'priority' => 'tinggi',
            'status' => 'aktif',
            'accent' => 'from-brand-500 to-rose-400',
            'icon_text' => 'LV',
            'topics_count' => 6,
            'completed_topics_count' => 2,
            'progress_percent' => 33,
            'stages' => collect(),
        ];

        $stage1 = (object) [
            'id' => 1,
            'goal_id' => 1,
            'goal' => $goal1,
            'title' => 'Tahap 1: Dasar Web dan PHP',
            'description' => 'Memahami fondasi HTML semantik, Tailwind CSS, dan dasar PHP OOP.',
            'position' => 1,
            'progress_percent' => 67,
            'completed_topics_count' => 2,
            'topics_count' => 3,
            'topics' => collect(),
        ];

        $stage2 = (object) [
            'id' => 2,
            'goal_id' => 1,
            'goal' => $goal1,
            'title' => 'Tahap 2: Fondasi Laravel',
            'description' => 'Mengenal alur kerja utama Laravel: routing, migration, Eloquent, dan Blade.',
            'position' => 2,
            'progress_percent' => 0,
            'completed_topics_count' => 0,
            'topics_count' => 3,
            'topics' => collect(),
        ];

        $stage1->topics = collect([
            (object) [
                'id' => 1,
                'stage_id' => 1,
                'stage' => $stage1,
                'title' => 'Struktur HTML Semantik',
                'description' => 'Mengenal elemen header, nav, main, section, dan formulir dasar.',
                'estimated_hours' => 4.0,
                'due_date' => '2026-12-15',
                'difficulty' => 'mudah',
                'status' => 'selesai',
                'position' => 1,
                'completed_at' => '15 Des 2026',
                'tasks_count' => 2,
                'completed_tasks_count' => 2,
                'resources_count' => 1,
                'notes_count' => 1,
            ],
            (object) [
                'id' => 2,
                'stage_id' => 1,
                'stage' => $stage1,
                'title' => 'Layout Responsif dengan Tailwind CSS',
                'description' => 'Menerapkan desain mobile-first dengan flexbox, grid, dan spacing Tailwind.',
                'estimated_hours' => 6.5,
                'due_date' => '2026-12-17',
                'difficulty' => 'mudah',
                'status' => 'selesai',
                'position' => 2,
                'completed_at' => '17 Des 2026',
                'tasks_count' => 3,
                'completed_tasks_count' => 3,
                'resources_count' => 2,
                'notes_count' => 1,
            ],
            (object) [
                'id' => 3,
                'stage_id' => 1,
                'stage' => $stage1,
                'title' => 'Dasar PHP Modern dan OOP',
                'description' => 'Variabel, array, fungsi, class, namespace, dan Composer autoload.',
                'estimated_hours' => 10.0,
                'due_date' => '2026-12-23',
                'difficulty' => 'sedang',
                'status' => 'sedang',
                'position' => 3,
                'completed_at' => null,
                'tasks_count' => 3,
                'completed_tasks_count' => 1,
                'resources_count' => 2,
                'notes_count' => 2,
            ],
        ]);

        $stage2->topics = collect([
            (object) [
                'id' => 4,
                'stage_id' => 2,
                'stage' => $stage2,
                'title' => 'Routing, Controller, dan Validasi',
                'description' => 'Mengatur rute web, resource controller, dan FormRequest.',
                'estimated_hours' => 8.0,
                'due_date' => '2027-01-02',
                'difficulty' => 'sedang',
                'status' => 'belum mulai',
                'position' => 1,
                'completed_at' => null,
                'tasks_count' => 0,
                'completed_tasks_count' => 0,
                'resources_count' => 0,
                'notes_count' => 0,
            ],
            (object) [
                'id' => 5,
                'stage_id' => 2,
                'stage' => $stage2,
                'title' => 'Migration dan Relasi Eloquent',
                'description' => 'Merancang tabel MySQL, relasi hasMany/belongsTo, dan eager loading.',
                'estimated_hours' => 9.0,
                'due_date' => '2027-01-09',
                'difficulty' => 'sedang',
                'status' => 'belum mulai',
                'position' => 2,
                'completed_at' => null,
                'tasks_count' => 0,
                'completed_tasks_count' => 0,
                'resources_count' => 0,
                'notes_count' => 0,
            ],
            (object) [
                'id' => 6,
                'stage_id' => 2,
                'stage' => $stage2,
                'title' => 'Blade Template dan Autentikasi Breeze',
                'description' => 'Menyusun komponen Blade yang rapi dan membatasi akses dengan Policy.',
                'estimated_hours' => 6.0,
                'due_date' => '2027-01-16',
                'difficulty' => 'mudah',
                'status' => 'belum mulai',
                'position' => 3,
                'completed_at' => null,
                'tasks_count' => 0,
                'completed_tasks_count' => 0,
                'resources_count' => 0,
                'notes_count' => 0,
            ],
        ]);

        $goal1->stages = collect([$stage1, $stage2]);

        $goal2 = (object) [
            'id' => 2,
            'title' => 'Dasar Desain Antarmuka (UI/UX) Mobile-First',
            'description' => 'Mempelajari hierarki visual, tipografi, kontras warna, dan perancangan wireframe.',
            'motivation' => 'Agar aplikasi yang dibuat nyaman dipakai pengguna di HP maupun desktop.',
            'start_level' => 'Pemula',
            'target_level' => 'Dasar Kuat',
            'start_date' => '2027-01-05',
            'target_date' => '2027-04-01',
            'priority' => 'sedang',
            'status' => 'ditunda',
            'accent' => 'from-slate-800 to-indigo-600',
            'icon_text' => 'UI',
            'topics_count' => 8,
            'completed_topics_count' => 1,
            'progress_percent' => 13,
            'stages' => collect([
                (object) [
                    'id' => 3,
                    'goal_id' => 2,
                    'title' => 'Tahap 1: Prinsip Visual Dasar',
                    'description' => 'Spacing, warna, kontras, dan keterbacaan teks.',
                    'position' => 1,
                    'progress_percent' => 50,
                    'completed_topics_count' => 1,
                    'topics_count' => 2,
                    'topics' => collect([
                        (object) [
                            'id' => 7,
                            'stage_id' => 3,
                            'title' => 'Hierarki Tipografi dan Whitespace',
                            'description' => 'Menjaga teks tetap ringkas dan mudah dipindai.',
                            'estimated_hours' => 3.0,
                            'due_date' => '2027-01-12',
                            'difficulty' => 'mudah',
                            'status' => 'selesai',
                            'position' => 1,
                            'completed_at' => '12 Des 2026',
                            'tasks_count' => 0,
                            'completed_tasks_count' => 0,
                            'resources_count' => 0,
                            'notes_count' => 0,
                        ],
                        (object) [
                            'id' => 8,
                            'stage_id' => 3,
                            'title' => 'Wireframing Mobile-First',
                            'description' => 'Merancang layar 360px sebelum memperluas ke desktop.',
                            'estimated_hours' => 4.0,
                            'due_date' => '2027-01-20',
                            'difficulty' => 'mudah',
                            'status' => 'belum mulai',
                            'position' => 2,
                            'completed_at' => null,
                            'tasks_count' => 0,
                            'completed_tasks_count' => 0,
                            'resources_count' => 0,
                            'notes_count' => 0,
                        ],
                    ]),
                ],
            ]),
        ];

        return collect([$goal1, $goal2]);
    }

    /**
     * Ambil satu tujuan berdasarkan ID (default ke tujuan pertama saat preview FE).
     */
    public static function findGoal(int $id): object
    {
        return self::goals()->firstWhere('id', $id) ?? self::goals()->first();
    }

    /**
     * Ambil detail lengkap satu topik beserta sub-tugas, sumber belajar, dan catatan.
     */
    public static function findTopic(int $id): object
    {
        $goals = self::goals();

        foreach ($goals as $goal) {
            foreach ($goal->stages as $stage) {
                $stage->goal = $goal;
                foreach ($stage->topics as $topic) {
                    if ($topic->id === $id) {
                        $topic->stage = $stage;

                        return self::attachTopicDetails($topic);
                    }
                }
            }
        }

        $fallbackGoal = $goals->first();
        $fallbackStage = $fallbackGoal->stages->first();
        $fallbackStage->goal = $fallbackGoal;
        $fallbackTopic = $fallbackStage->topics->last();
        $fallbackTopic->stage = $fallbackStage;

        return self::attachTopicDetails($fallbackTopic);
    }

    /**
     * Lengkapi detail sub-tugas, sumber belajar, dan catatan contoh untuk topik.
     */
    private static function attachTopicDetails(object $topic): object
    {
        $topic->tasks = collect([
            (object) ['id' => 1, 'title' => 'Latihan membuat class, properti, dan method sederhana', 'is_done' => true, 'position' => 1],
            (object) ['id' => 2, 'title' => 'Memahami namespace dan PSR-4 autoload di Composer', 'is_done' => false, 'position' => 2],
            (object) ['id' => 3, 'title' => 'Mengerjakan 3 latihan kecil pewarisan (inheritance) & interface', 'is_done' => false, 'position' => 3],
        ]);

        $topic->resources = collect([
            (object) [
                'id' => 1,
                'title' => 'Dokumentasi Resmi PHP — Classes and Objects',
                'type' => 'link',
                'url' => 'https://www.php.net/manual/en/language.oop5.php',
                'is_done' => true,
            ],
            (object) [
                'id' => 2,
                'title' => 'Panduan PHP Modern: PHP The Right Way',
                'type' => 'artikel',
                'url' => 'https://phptherightway.com/',
                'is_done' => false,
            ],
        ]);

        $topic->notes = collect([
            (object) [
                'id' => 1,
                'body' => "Selalu gunakan typed properties dan return type pada method agar kode lebih jelas dan mudah diperiksa.\n\nContoh:\n- Pisahkan logika bisnis ke class terpisah\n- Hindari menaruh terlalu banyak tanggung jawab di satu class",
                'updated_at_human' => 'Hari ini, 14:20 WIB',
            ],
            (object) [
                'id' => 2,
                'body' => 'Ingat untuk menjalankan `composer dump-autoload` jika menambah namespace baru di luar folder `app/`.',
                'updated_at_human' => 'Kemarin, 20:05 WIB',
            ],
        ]);

        return $topic;
    }

    /**
     * Data ringkasan dashboard sesuai kontrak PLANNING-TAHAP-1.md.
     *
     * @return array<string, mixed>
     */
    public static function dashboard(bool $empty = false): array
    {
        if ($empty) {
            return [
                'summary' => [
                    'active_goals_count' => 0,
                    'completed_topics_count' => 0,
                    'total_topics_count' => 0,
                    'average_progress' => 0,
                ],
                'nextTopic' => null,
                'activeGoals' => collect(),
                'upcomingTopics' => collect(),
                'recentCompletedTopics' => collect(),
            ];
        }

        $activeGoals = self::goals()->where('status', 'aktif')->values();

        return [
            'summary' => [
                'active_goals_count' => $activeGoals->count(),
                'completed_topics_count' => 2,
                'total_topics_count' => 6,
                'average_progress' => 33,
            ],
            'nextTopic' => (object) [
                'id' => 3,
                'title' => 'Dasar PHP Modern dan OOP',
                'status' => 'sedang',
                'estimated_hours' => 10.0,
                'due_date' => '23 Des 2026',
                'goal_title' => 'Belajar Pengembangan Web dengan Laravel',
                'stage_title' => 'Tahap 1: Dasar Web dan PHP',
            ],
            'activeGoals' => $activeGoals,
            'upcomingTopics' => collect([
                (object) [
                    'id' => 3,
                    'title' => 'Dasar PHP Modern dan OOP',
                    'goal_title' => 'Belajar Pengembangan Web dengan Laravel',
                    'due_date' => '23 Des 2026',
                    'status' => 'sedang',
                ],
                (object) [
                    'id' => 4,
                    'title' => 'Routing, Controller, dan Validasi',
                    'goal_title' => 'Belajar Pengembangan Web dengan Laravel',
                    'due_date' => '02 Jan 2027',
                    'status' => 'belum mulai',
                ],
            ]),
            'recentCompletedTopics' => collect([
                (object) [
                    'id' => 2,
                    'title' => 'Layout Responsif dengan Tailwind CSS',
                    'goal_title' => 'Belajar Pengembangan Web dengan Laravel',
                    'completed_at' => '17 Des 2026',
                ],
                (object) [
                    'id' => 1,
                    'title' => 'Struktur HTML Semantik',
                    'goal_title' => 'Belajar Pengembangan Web dengan Laravel',
                    'completed_at' => '15 Des 2026',
                ],
            ]),
        ];
    }

    /**
     * Daftar catatan lintas topik untuk halaman /notes.
     *
     * @return Collection<int, object>
     */
    public static function notes(?string $search = null): Collection
    {
        $items = collect([
            (object) [
                'id' => 1,
                'topic_id' => 3,
                'topic_title' => 'Dasar PHP Modern dan OOP',
                'goal_title' => 'Belajar Pengembangan Web dengan Laravel',
                'body' => 'Selalu gunakan typed properties dan return type pada method agar kode lebih jelas dan mudah diperiksa. Pisahkan logika bisnis ke class terpisah.',
                'updated_at_human' => 'Hari ini, 14:20 WIB',
            ],
            (object) [
                'id' => 2,
                'topic_id' => 2,
                'topic_title' => 'Layout Responsif dengan Tailwind CSS',
                'goal_title' => 'Belajar Pengembangan Web dengan Laravel',
                'body' => 'Mulai styling dari layar HP (tanpa prefix), lalu tambahkan sm:, md:, dan lg: untuk layar lebih lebar. Hindari lebar tetap yang membuat halaman overflow.',
                'updated_at_human' => '17 Des 2026',
            ],
            (object) [
                'id' => 3,
                'topic_id' => 1,
                'topic_title' => 'Struktur HTML Semantik',
                'goal_title' => 'Belajar Pengembangan Web dengan Laravel',
                'body' => 'Gunakan tag <main>, <header>, <nav>, dan <section> yang tepat agar struktur halaman rapi dan mudah dibaca pembaca layar maupun mesin pencari.',
                'updated_at_human' => '15 Des 2026',
            ],
        ]);

        if (! $search) {
            return $items;
        }

        $needle = mb_strtolower(trim($search));

        return $items->filter(function (object $note) use ($needle) {
            return str_contains(mb_strtolower($note->body), $needle)
                || str_contains(mb_strtolower($note->topic_title), $needle)
                || str_contains(mb_strtolower($note->goal_title), $needle);
        })->values();
    }

    /**
     * Data contoh pratinjau Import Roadmap (Langkah 3 & 4).
     *
     * @return array<string, mixed>
     */
    public static function importPreview(): array
    {
        return [
            'goal_title' => 'Belajar Web Development Modern',
            'start_date' => '2026-12-18',
            'target_goal_id' => null,
            'format' => 'markdown',
            'source_type' => 'text',
            'summary' => [
                'stages' => 2,
                'topics' => 3,
                'tasks' => 2,
                'warnings' => 1,
                'errors' => 0,
            ],
            'warnings' => [
                'Baris 7: Estimasi jam tidak ditulis pada topik "PHP dasar", nilai dibiarkan kosong.',
            ],
            'errors' => [],
            'items' => [
                [
                    'title' => 'Tahap 1: Dasar',
                    'topics' => [
                        [
                            'title' => 'HTML Semantik',
                            'estimated_hours' => 10,
                            'status' => 'belum mulai',
                            'link' => null,
                            'tasks' => [],
                        ],
                        [
                            'title' => 'CSS dan Layout Responsif',
                            'estimated_hours' => 15,
                            'status' => 'belum mulai',
                            'link' => 'https://example.com/css',
                            'tasks' => [
                                'Latihan layout flexbox',
                                'Latihan grid mobile-first',
                            ],
                        ],
                    ],
                ],
                [
                    'title' => 'Tahap 2: Backend',
                    'topics' => [
                        [
                            'title' => 'PHP Dasar',
                            'estimated_hours' => null,
                            'status' => 'belum mulai',
                            'link' => null,
                            'tasks' => [],
                        ],
                    ],
                ],
            ],
        ];
    }
}
