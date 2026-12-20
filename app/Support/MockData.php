<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Data tiruan (MockData) untuk Tahap 2: Frontend Develop (Paket A).
 * Struktur array/properti disamakan persis dengan kontrak JSON di docs/PLAN.md Bagian 3.
 */
class MockData
{
    /**
     * Peta tahap pet berdasarkan streak atau override pratinjau (?pet=).
     *
     * @return array{stage: string, mood: string, label: string}
     */
    public static function petState(int $streak, string $streakStatus, bool $isLitToday, bool $isRestDayToday, ?string $overrideStage = null): array
    {
        $validStages = ['telur', 'anak', 'remaja', 'dewasa', 'legendaris'];

        if ($overrideStage && in_array($overrideStage, $validStages, true)) {
            $stage = $overrideStage;
        } elseif ($streak <= 0) {
            $stage = 'telur';
        } elseif ($streak <= 6) {
            $stage = 'anak';
        } elseif ($streak <= 29) {
            $stage = 'remaja';
        } elseif ($streak <= 99) {
            $stage = 'dewasa';
        } else {
            $stage = 'legendaris';
        }

        if ($isRestDayToday) {
            $mood = 'tidur';
            $label = "Pet tahap {$stage} sedang tidur nyenyak karena hari istirahat";
        } elseif ($isLitToday) {
            $mood = 'ceria';
            $label = "Pet tahap {$stage} ceria dengan api streak menyala {$streak} hari";
        } elseif ($streakStatus === 'putus') {
            $mood = 'sedih';
            $label = 'Pet telur tampak sedih karena streak baru putus, ayo nyalakan lagi hari ini';
        } else {
            $mood = 'menunggu';
            $label = "Pet tahap {$stage} mengantuk menunggu 1 sub-tugas selesai hari ini";
        }

        return [
            'stage' => $stage,
            'mood' => $mood,
            'label' => $label,
        ];
    }

    /**
     * Bangun data streak untuk 4 kondisi wajib: menyala, menunggu, putus, istirahat.
     *
     * @return array<string, mixed>
     */
    public static function streakSummary(?string $state = null, ?string $overridePet = null): array
    {
        $state = $state ?: 'menyala';

        return match ($state) {
            'menunggu' => [
                'current' => 7,
                'longest' => 14,
                'is_lit_today' => false,
                'status' => 'belum menyala',
                'is_rest_day_today' => false,
                'today_rest_day_id' => null,
                'pet' => self::petState(7, 'belum menyala', false, false, $overridePet),
            ],
            'putus' => [
                'current' => 0,
                'longest' => 14,
                'is_lit_today' => false,
                'status' => 'putus',
                'is_rest_day_today' => false,
                'today_rest_day_id' => null,
                'pet' => self::petState(0, 'putus', false, false, $overridePet),
            ],
            'istirahat' => [
                'current' => 7,
                'longest' => 14,
                'is_lit_today' => false,
                'status' => 'istirahat',
                'is_rest_day_today' => true,
                'today_rest_day_id' => 1,
                'pet' => self::petState(7, 'istirahat', false, true, $overridePet),
            ],
            default => [
                'current' => 7,
                'longest' => 14,
                'is_lit_today' => true,
                'status' => 'menyala',
                'is_rest_day_today' => false,
                'today_rest_day_id' => null,
                'pet' => self::petState(7, 'menyala', true, false, $overridePet),
            ],
        };
    }

    /**
     * Data Dashboard sesuai kontrak docs/PLAN.md 3.1.
     *
     * @return array<string, mixed>
     */
    public static function dashboard(bool $empty = false, ?string $state = null, ?string $pet = null): array
    {
        $streak = self::streakSummary($empty ? 'putus' : $state, $pet);
        if ($empty) {
            $streak['current'] = 0;
            $streak['longest'] = 0;
            $streak['status'] = 'belum menyala';
            $streak['pet'] = self::petState(0, 'belum menyala', false, false, $pet);
        }

        if ($empty) {
            return [
                'streak' => $streak,
                'active_session' => null,
                'paused_tasks' => [],
                'active_goals' => [],
                'targets' => [],
            ];
        }

        return [
            'streak' => $streak,
            'active_session' => [
                'session_id' => 42,
                'task_id' => 12,
                'task_title' => 'Namespace dan PSR-4',
                'topic_title' => 'Dasar PHP Modern',
                'goal_title' => 'Belajar Laravel 13',
                'status' => 'running',
                'active_seconds' => 1080,
            ],
            'paused_tasks' => [
                [
                    'task_id' => 12,
                    'title' => 'Namespace dan PSR-4',
                    'topic_title' => 'Dasar PHP Modern',
                    'goal_title' => 'Belajar Laravel 13',
                    'saved_minutes' => 18,
                    'is_auto_paused' => true,
                ],
            ],
            'active_goals' => array_values(array_filter(self::goals(), fn ($g) => $g['status'] === 'aktif')),
            'targets' => self::targets(),
        ];
    }

    /**
     * Daftar tujuan tiruan untuk halaman /goals dan Dashboard.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function goals(): array
    {
        return [
            [
                'id' => 1,
                'title' => 'Belajar Laravel 13',
                'description' => 'Kuasai fondasi web, PHP modern, hingga deploy aplikasi Laravel.',
                'motivation' => 'Membangun aplikasi web sendiri dengan struktur yang rapi.',
                'start_level' => 'Pemula',
                'target_level' => 'Menengah',
                'start_date' => '2026-12-10',
                'target_date' => '2027-03-18',
                'priority' => 'tinggi',
                'status' => 'aktif',
                'icon_text' => 'LV',
                'progress_percent' => 33,
                'completed_topics_count' => 2,
                'topics_count' => 6,
                'has_locked_items' => true,
                'next_topic' => [
                    'id' => 3,
                    'title' => 'Dasar PHP Modern',
                ],
            ],
            [
                'id' => 2,
                'title' => 'Dasar Desain UI Mobile-First',
                'description' => 'Hierarki tipografi, kontras warna WCAG AA, dan wireframe responsif.',
                'motivation' => 'Membuat antarmuka nyaman dipakai di layar 360 px hingga desktop.',
                'start_level' => 'Pemula',
                'target_level' => 'Dasar Kuat',
                'start_date' => '2026-12-01',
                'target_date' => '2027-02-28',
                'priority' => 'sedang',
                'status' => 'ditunda',
                'icon_text' => 'UI',
                'progress_percent' => 50,
                'completed_topics_count' => 1,
                'topics_count' => 2,
                'has_locked_items' => true,
                'next_topic' => [
                    'id' => 8,
                    'title' => 'Wireframe Layar 360 px',
                ],
            ],
        ];
    }

    /**
     * Detail tujuan beserta tahapan dan topik (sesuai docs/PLAN.md 3.2).
     *
     * @return array<string, mixed>
     */
    public static function goalDetail(int $goalId): array
    {
        $goals = self::goals();
        $goal = collect($goals)->firstWhere('id', $goalId) ?? $goals[0];

        return [
            'goal' => $goal,
            'latest_import_batch' => [
                'id' => 4,
                'created_at_human' => '20 Des 2026, 10:00 WIB',
            ],
            'stages' => [
                [
                    'id' => 1,
                    'title' => 'Tahap 1: Dasar Web dan PHP',
                    'description' => 'Fondasi HTML, Tailwind CSS, dan PHP OOP.',
                    'position' => 1,
                    'is_completed' => false,
                    'has_locked_items' => true,
                    'completed_topics_count' => 2,
                    'topics_count' => 3,
                    'topics' => [
                        [
                            'id' => 1,
                            'title' => 'HTML Semantik',
                            'status' => 'selesai',
                            'estimated_hours' => 4.0,
                            'due_date' => '15 Des 2026',
                            'tasks_count' => 1,
                            'completed_tasks_count' => 1,
                            'has_locked_items' => true,
                        ],
                        [
                            'id' => 2,
                            'title' => 'Tailwind CSS Mobile-First',
                            'status' => 'selesai',
                            'estimated_hours' => 6.0,
                            'due_date' => '18 Des 2026',
                            'tasks_count' => 2,
                            'completed_tasks_count' => 2,
                            'has_locked_items' => true,
                        ],
                        [
                            'id' => 3,
                            'title' => 'Dasar PHP Modern',
                            'status' => 'sedang',
                            'estimated_hours' => 10.0,
                            'due_date' => '24 Des 2026',
                            'tasks_count' => 3,
                            'completed_tasks_count' => 1,
                            'has_locked_items' => true,
                        ],
                    ],
                ],
                [
                    'id' => 2,
                    'title' => 'Tahap 2: Fondasi Laravel',
                    'description' => 'Routing, Migration, Eloquent, dan Policy.',
                    'position' => 2,
                    'is_completed' => false,
                    'has_locked_items' => false,
                    'completed_topics_count' => 0,
                    'topics_count' => 3,
                    'topics' => [
                        [
                            'id' => 4,
                            'title' => 'Routing dan Controller',
                            'status' => 'belum mulai',
                            'estimated_hours' => 6.0,
                            'due_date' => '02 Jan 2027',
                            'tasks_count' => 1,
                            'completed_tasks_count' => 0,
                            'has_locked_items' => false,
                        ],
                        [
                            'id' => 5,
                            'title' => 'Migration dan Eloquent',
                            'status' => 'belum mulai',
                            'estimated_hours' => 8.0,
                            'due_date' => '08 Jan 2027',
                            'tasks_count' => 1,
                            'completed_tasks_count' => 0,
                            'has_locked_items' => false,
                        ],
                        [
                            'id' => 6,
                            'title' => 'Policy dan FormRequest',
                            'status' => 'belum mulai',
                            'estimated_hours' => 5.0,
                            'due_date' => '14 Jan 2027',
                            'tasks_count' => 1,
                            'completed_tasks_count' => 0,
                            'has_locked_items' => false,
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Detail Topik — hanya menampilkan daftar sub-tugas (sesuai docs/PLAN.md 3.3).
     *
     * @return array<string, mixed>
     */
    public static function topicDetail(int $topicId, bool $hasConflictSession = false): array
    {
        if ($topicId === 4) {
            return [
                'topic' => [
                    'id' => 4,
                    'title' => 'Routing dan Controller',
                    'status' => 'belum mulai',
                    'stage' => ['id' => 2, 'title' => 'Tahap 2: Fondasi Laravel'],
                    'goal' => ['id' => 1, 'title' => 'Belajar Laravel 13'],
                    'has_locked_items' => false,
                ],
                'active_session_task_id' => $hasConflictSession ? 12 : null,
                'tasks' => [
                    // Contoh topik tanpa sub-tugas manual -> otomatis punya 1 sub-tugas default bernama sama
                    [
                        'id' => 14,
                        'title' => 'Routing dan Controller',
                        'status' => 'belum',
                        'is_locked' => false,
                        'is_default' => true,
                        'position' => 1,
                    ],
                ],
            ];
        }

        return [
            'topic' => [
                'id' => 3,
                'title' => 'Dasar PHP Modern',
                'status' => 'sedang',
                'stage' => ['id' => 1, 'title' => 'Tahap 1: Dasar Web dan PHP'],
                'goal' => ['id' => 1, 'title' => 'Belajar Laravel 13'],
                'has_locked_items' => true,
            ],
            'active_session_task_id' => $hasConflictSession ? 12 : null,
            'tasks' => [
                [
                    'id' => 11,
                    'title' => 'Latihan class dan method',
                    'status' => 'selesai',
                    'is_locked' => true,
                    'position' => 1,
                    'summary' => [
                        'total_active_seconds' => 2700,
                        'sessions_count' => 2,
                        'first_started_at' => '18 Des 2026',
                        'completed_at' => '19 Des 2026',
                        'notes_count' => 2,
                        'resources_count' => 1,
                        'reflection' => 'Memahami encapsulation dan constructor property promotion di PHP 8.',
                    ],
                ],
                [
                    'id' => 12,
                    'title' => 'Namespace dan PSR-4',
                    'status' => 'dijeda',
                    'is_locked' => false,
                    'position' => 2,
                    'saved_active_seconds' => 1080,
                    'is_auto_paused' => true,
                ],
                [
                    'id' => 13,
                    'title' => 'Latihan interface dan trait',
                    'status' => 'belum',
                    'is_locked' => false,
                    'position' => 3,
                ],
            ],
        ];
    }

    /**
     * Data Mode Fokus (sesuai docs/PLAN.md 3.4).
     *
     * @return array<string, mixed>
     */
    public static function focusSession(int $taskId, bool $firstLitToday = true): array
    {
        $taskMap = [
            12 => ['id' => 12, 'title' => 'Namespace dan PSR-4', 'status' => 'dijeda', 'prior' => 1080],
            13 => ['id' => 13, 'title' => 'Latihan interface dan trait', 'status' => 'belum', 'prior' => 0],
            14 => ['id' => 14, 'title' => 'Routing dan Controller', 'status' => 'belum', 'prior' => 0],
        ];

        $chosen = $taskMap[$taskId] ?? $taskMap[12];

        return [
            'task' => [
                'id' => $chosen['id'],
                'title' => $chosen['title'],
                'status' => $chosen['status'],
                'topic' => ['id' => 3, 'title' => 'Dasar PHP Modern'],
                'goal' => ['id' => 1, 'title' => 'Belajar Laravel 13'],
            ],
            'session' => [
                'id' => 42,
                'status' => 'running',
                'started_at' => now()->subMinutes(12)->toIso8601String(),
                'paused_at' => null,
                'paused_seconds' => 120,
                'prior_active_seconds' => $chosen['prior'],
                'server_now' => now()->toIso8601String(),
                'computed_active_seconds' => 720,
                'last_heartbeat_at' => now()->subSeconds(10)->toIso8601String(),
            ],
            'will_light_streak_today' => $firstLitToday,
            'streak_after_finish' => [
                'current' => 8,
                'longest' => 14,
                'new_badge' => ['code' => 'streak_7', 'label' => '7 Hari Beruntun', 'threshold_days' => 7],
            ],
            'resources' => [
                [
                    'id' => 5,
                    'title' => 'Standar Autoloading PSR-4',
                    'type' => 'link',
                    'url' => 'https://www.php-fig.org/psr/psr-4/',
                    'study_session_id' => 42,
                ],
            ],
            'notes' => [
                [
                    'id' => 9,
                    'body' => 'Autoload PSR-4 memetakan namespace App\\ langsung ke folder app/.',
                    'study_session_id' => 42,
                    'created_at_human' => '19:15 WIB',
                ],
            ],
        ];
    }

    /**
     * Data History sub-tugas permanen (sesuai docs/PLAN.md 3.5).
     *
     * @return array<string, mixed>
     */
    public static function taskHistory(int $taskId, bool $empty = false): array
    {
        $isLocked = $taskId === 11;

        return [
            'task' => [
                'id' => $taskId,
                'title' => $isLocked ? 'Latihan class dan method' : 'Namespace dan PSR-4',
                'status' => $isLocked ? 'selesai' : 'dijeda',
                'is_locked' => $isLocked,
                'topic_id' => 3,
                'topic_title' => 'Dasar PHP Modern',
                'goal_id' => 1,
                'goal_title' => 'Belajar Laravel 13',
                'total_active_seconds' => $empty ? 0 : ($isLocked ? 2700 : 1080),
                'total_paused_seconds' => $empty ? 0 : ($isLocked ? 300 : 180),
                'sessions_count' => $empty ? 0 : ($isLocked ? 2 : 1),
                'first_started_at' => $empty ? null : '18 Des 2026',
                'completed_at' => $isLocked ? '19 Des 2026' : null,
            ],
            'sessions' => $empty ? [] : [
                [
                    'id' => 32,
                    'date' => '19 Des 2026',
                    'started_time' => '20:00',
                    'ended_time' => '20:30',
                    'active_seconds' => 1500,
                    'paused_seconds' => 300,
                    'status' => $isLocked ? 'completed' : 'paused',
                    'is_auto_paused' => ! $isLocked,
                    'reflection' => $isLocked ? 'Memahami encapsulation dan constructor property promotion.' : null,
                    'notes' => [
                        ['id' => 4, 'body' => 'Gunakan typed properties dan readonly bila properti tidak berubah.'],
                    ],
                    'resources' => [
                        ['id' => 2, 'title' => 'PHP OOP Docs', 'type' => 'link', 'url' => 'https://www.php.net/manual/en/language.oop5.php'],
                    ],
                ],
                ...($isLocked ? [[
                    'id' => 31,
                    'date' => '18 Des 2026',
                    'started_time' => '19:15',
                    'ended_time' => '19:35',
                    'active_seconds' => 1200,
                    'paused_seconds' => 0,
                    'status' => 'paused',
                    'is_auto_paused' => false,
                    'reflection' => null,
                    'notes' => [
                        ['id' => 3, 'body' => 'Membedakan visibility public, protected, dan private.'],
                    ],
                    'resources' => [],
                ]] : []),
            ],
        ];
    }

    /**
     * Data halaman Streak lengkap: Pet, kalender 12 minggu, hari istirahat, dan 8 lencana.
     *
     * @return array<string, mixed>
     */
    public static function streakPage(?string $state = null, ?string $overridePet = null): array
    {
        $streak = self::streakSummary($state, $overridePet);

        // Bangun kalender 12 minggu (84 hari) bervariasi nyata: lit, rest, empty
        $today = Carbon::now('Asia/Jakarta')->startOfDay();
        $start = $today->copy()->subDays(83);
        $litOffsets = [0, 1, 2, 3, 4, 6, 7, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 28, 29, 30, 35, 36, 40, 41, 42, 48, 49, 55, 56, 60, 65, 70, 72];
        $restOffsets = [5, 15, 25, 39];

        if ($state === 'menunggu' || $state === 'putus' || $state === 'istirahat') {
            $litOffsets = array_values(array_diff($litOffsets, [0]));
        }
        if ($state === 'putus') {
            $litOffsets = array_values(array_diff($litOffsets, [1]));
        }
        if ($state === 'istirahat') {
            $restOffsets[] = 0;
        }

        $days = [];
        for ($i = 0; $i < 84; $i++) {
            $date = $start->copy()->addDays($i);
            $daysAgo = 83 - $i;

            if (in_array($daysAgo, $litOffsets, true)) {
                $cellState = 'lit';
                $minutes = 25 + (($i * 11) % 45);
                $tasksCompleted = 1 + ($i % 3);
            } elseif (in_array($daysAgo, $restOffsets, true)) {
                $cellState = 'rest';
                $minutes = 0;
                $tasksCompleted = 0;
            } else {
                $cellState = 'empty';
                $minutes = 0;
                $tasksCompleted = 0;
            }

            $days[] = [
                'date' => $date->toDateString(),
                'label' => $date->translatedFormat('d M Y'),
                'state' => $cellState,
                'minutes' => $minutes,
                'tasks_completed' => $tasksCompleted,
            ];
        }

        $calendarWeeks = array_chunk($days, 7);

        return [
            'streak' => $streak,
            'rest_day' => [
                'weekly_limit' => 2,
                'used_this_week' => $state === 'istirahat' ? 2 : 1,
                'remaining_this_week' => $state === 'istirahat' ? 0 : 1,
                'today_date' => $today->toDateString(),
                'upcoming' => [
                    [
                        'id' => 3,
                        'rest_date' => $today->copy()->addDays(2)->toDateString(),
                        'label' => $today->copy()->addDays(2)->translatedFormat('D, d M Y'),
                    ],
                ],
            ],
            'calendar_weeks' => $calendarWeeks,
            'badges' => [
                ['code' => 'streak_3', 'threshold_days' => 3, 'label' => '3 Hari', 'unlocked' => true, 'awarded_at' => '05 Des 2026'],
                ['code' => 'streak_7', 'threshold_days' => 7, 'label' => '7 Hari', 'unlocked' => true, 'awarded_at' => '09 Des 2026'],
                ['code' => 'streak_14', 'threshold_days' => 14, 'label' => '14 Hari', 'unlocked' => true, 'awarded_at' => '16 Des 2026'],
                ['code' => 'streak_30', 'threshold_days' => 30, 'label' => '30 Hari', 'unlocked' => false, 'awarded_at' => null],
                ['code' => 'streak_60', 'threshold_days' => 60, 'label' => '60 Hari', 'unlocked' => false, 'awarded_at' => null],
                ['code' => 'streak_100', 'threshold_days' => 100, 'label' => '100 Hari', 'unlocked' => false, 'awarded_at' => null],
                ['code' => 'streak_200', 'threshold_days' => 200, 'label' => '200 Hari', 'unlocked' => false, 'awarded_at' => null],
                ['code' => 'streak_365', 'threshold_days' => 365, 'label' => '365 Hari', 'unlocked' => false, 'awarded_at' => null],
            ],
        ];
    }

    /**
     * Data Pengaturan Notifikasi (sesuai docs/PLAN.md 3.7).
     *
     * @return array<string, mixed>
     */
    public static function notificationSettings(): array
    {
        return [
            'settings' => [
                'push_enabled' => true,
                'email_enabled' => true,
                'daily_reminder_time' => '19:00',
                'streak_risk_time' => '21:00',
                'weekly_summary_email' => false,
                'review_reminder_enabled' => false,
            ],
            'vapid_public_key' => 'MOCK_VAPID_PUBLIC_KEY',
            'subscriptions_count' => 1,
            'timezone' => 'Asia/Jakarta',
        ];
    }

    /**
     * Data pratinjau Import Roadmap (termasuk catatan sub-tugas default otomatis).
     *
     * @return array<string, mixed>
     */
    public static function importPreview(bool $hasError = false): array
    {
        return [
            'goal_title' => 'Belajar Web Development Modern',
            'start_date' => now('Asia/Jakarta')->toDateString(),
            'target_goal_id' => null,
            'format' => 'markdown',
            'source_type' => 'text',
            'summary' => [
                'stages' => 2,
                'topics' => 3,
                'tasks' => 4,
                'warnings' => 1,
                'errors' => $hasError ? 1 : 0,
            ],
            'warnings' => [
                'Topik "HTML Semantik" dan "PHP Dasar" tidak memiliki sub-tugas; otomatis dibuatkan 1 sub-tugas default.',
            ],
            'errors' => $hasError ? [
                'Baris 5: URL tidak valid (hanya http atau https yang diterima).',
            ] : [],
            'items' => [
                [
                    'title' => 'Tahap 1: Dasar',
                    'topics' => [
                        [
                            'title' => 'HTML Semantik',
                            'estimated_hours' => 5,
                            'status' => 'belum mulai',
                            'link' => null,
                            'tasks' => ['HTML Semantik (default)'],
                        ],
                        [
                            'title' => 'CSS Flexbox & Grid',
                            'estimated_hours' => 8,
                            'status' => 'belum mulai',
                            'link' => 'https://developer.mozilla.org/en-US/docs/Web/CSS',
                            'tasks' => ['Latihan layout flexbox', 'Latihan grid mobile-first'],
                        ],
                    ],
                ],
                [
                    'title' => 'Tahap 2: Backend',
                    'topics' => [
                        [
                            'title' => 'PHP Dasar',
                            'estimated_hours' => 10,
                            'status' => 'belum mulai',
                            'link' => null,
                            'tasks' => ['PHP Dasar (default)'],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Daftar target belajar tiruan Paket B (harian, mingguan, bulanan, tahunan).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function targets(bool $empty = false): array
    {
        if ($empty) {
            return [];
        }

        return [
            [
                'id' => 1,
                'title' => 'Belajar rutin tiap hari',
                'period_type' => 'daily',
                'period_label' => 'Harian',
                'metric_type' => 'minutes',
                'metric_label' => 'menit',
                'target_value' => 45,
                'current_value' => 35,
                'percent' => 78,
                'goal_id' => null,
                'goal_title' => 'Semua tujuan',
                'is_recurring' => true,
            ],
            [
                'id' => 2,
                'title' => 'Selesaikan 5 sub-tugas Laravel',
                'period_type' => 'weekly',
                'period_label' => 'Mingguan',
                'metric_type' => 'tasks',
                'metric_label' => 'sub-tugas',
                'target_value' => 5,
                'current_value' => 4,
                'percent' => 80,
                'goal_id' => 1,
                'goal_title' => 'Belajar Laravel 13',
                'is_recurring' => true,
            ],
            [
                'id' => 3,
                'title' => 'Sprint Desember 2026',
                'period_type' => 'monthly',
                'period_label' => 'Bulanan (Des 2026)',
                'metric_type' => 'minutes',
                'metric_label' => 'menit',
                'target_value' => 900,
                'current_value' => 620,
                'percent' => 69,
                'goal_id' => null,
                'goal_title' => 'Semua tujuan',
                'is_recurring' => false,
            ],
            [
                'id' => 4,
                'title' => 'Target tahunan 2026',
                'period_type' => 'yearly',
                'period_label' => 'Tahunan',
                'metric_type' => 'tasks',
                'metric_label' => 'sub-tugas',
                'target_value' => 120,
                'current_value' => 48,
                'percent' => 40,
                'goal_id' => null,
                'goal_title' => 'Semua tujuan',
                'is_recurring' => true,
            ],
        ];
    }

    /**
     * Data Ringkasan 4 tab (today, week, month, year) sesuai docs/PLAN.md 3.8.
     *
     * @return array<string, mixed>
     */
    public static function summary(string $tab = 'week'): array
    {
        $map = [
            'today' => [
                'tab' => 'today',
                'period_label' => 'Hari ini · 20 Des 2026',
                'metrics' => [
                    'total_minutes' => 45,
                    'tasks_completed' => 2,
                    'lit_days' => 1,
                    'sessions_count' => 2,
                    'top_goal' => ['title' => 'Belajar Laravel 13', 'minutes' => 45],
                    'best_day' => ['date' => '20 Des 2026', 'minutes' => 45],
                ],
                'comparison' => ['minutes_diff_percent' => 15, 'tasks_diff' => 1],
                'targets' => array_values(array_filter(self::targets(), fn ($t) => $t['period_type'] === 'daily')),
            ],
            'month' => [
                'tab' => 'month',
                'period_label' => 'Desember 2026',
                'metrics' => [
                    'total_minutes' => 620,
                    'tasks_completed' => 19,
                    'lit_days' => 15,
                    'sessions_count' => 26,
                    'top_goal' => ['title' => 'Belajar Laravel 13', 'minutes' => 490],
                    'best_day' => ['date' => '14 Des 2026', 'minutes' => 85],
                ],
                'comparison' => ['minutes_diff_percent' => 24, 'tasks_diff' => 6],
                'targets' => array_values(array_filter(self::targets(), fn ($t) => $t['period_type'] === 'monthly')),
            ],
            'year' => [
                'tab' => 'year',
                'period_label' => 'Tahun 2026',
                'metrics' => [
                    'total_minutes' => 1840,
                    'tasks_completed' => 48,
                    'lit_days' => 44,
                    'sessions_count' => 72,
                    'top_goal' => ['title' => 'Belajar Laravel 13', 'minutes' => 1320],
                    'best_day' => ['date' => '14 Des 2026', 'minutes' => 85],
                ],
                'comparison' => ['minutes_diff_percent' => 100, 'tasks_diff' => 48],
                'targets' => array_values(array_filter(self::targets(), fn ($t) => $t['period_type'] === 'yearly')),
            ],
            'week' => [
                'tab' => 'week',
                'period_label' => 'Minggu ini · 14–20 Des 2026',
                'metrics' => [
                    'total_minutes' => 245,
                    'tasks_completed' => 7,
                    'lit_days' => 6,
                    'sessions_count' => 10,
                    'top_goal' => ['title' => 'Belajar Laravel 13', 'minutes' => 195],
                    'best_day' => ['date' => '14 Des 2026', 'minutes' => 85],
                ],
                'comparison' => ['minutes_diff_percent' => 18, 'tasks_diff' => 2],
                'targets' => array_values(array_filter(self::targets(), fn ($t) => $t['period_type'] === 'weekly')),
            ],
        ];

        return $map[$tab] ?? $map['week'];
    }

    /**
     * Data Jurnal otomatis per tanggal dengan pencarian & filter tujuan.
     *
     * @return array<string, mixed>
     */
    public static function journal(?string $search = null, ?int $goalId = null, bool $empty = false): array
    {
        $days = $empty ? [] : [
            [
                'date_label' => 'Minggu, 20 Des 2026',
                'entries' => [
                    [
                        'session_id' => 41,
                        'goal_id' => 1,
                        'goal_title' => 'Belajar Laravel 13',
                        'task_title' => 'Latihan class dan method',
                        'duration_minutes' => 25,
                        'completed_time' => '20:30 WIB',
                        'reflection' => 'Memahami encapsulation dan constructor property promotion di PHP 8.',
                    ],
                    [
                        'session_id' => 40,
                        'goal_id' => 2,
                        'goal_title' => 'Dasar Desain UI Mobile-First',
                        'task_title' => 'Hierarki Tipografi',
                        'duration_minutes' => 20,
                        'completed_time' => '09:40 WIB',
                        'reflection' => 'Kontras teks minimal 4.5:1 membuat layar kecil tetap nyaman dibaca.',
                    ],
                ],
            ],
            [
                'date_label' => 'Sabtu, 19 Des 2026',
                'entries' => [
                    [
                        'session_id' => 38,
                        'goal_id' => 1,
                        'goal_title' => 'Belajar Laravel 13',
                        'task_title' => 'Tailwind CSS Mobile-First',
                        'duration_minutes' => 40,
                        'completed_time' => '19:50 WIB',
                        'reflection' => 'Mulai styling dari 360px dulu lalu perluas dengan breakpoint sm dan lg.',
                    ],
                ],
            ],
        ];

        if ($goalId || ($search && trim($search) !== '')) {
            $needle = mb_strtolower(trim((string) $search));
            $filteredDays = [];

            foreach ($days as $day) {
                $entries = array_values(array_filter($day['entries'], function ($entry) use ($goalId, $needle) {
                    if ($goalId && $entry['goal_id'] !== $goalId) {
                        return false;
                    }
                    if ($needle !== '') {
                        $haystack = mb_strtolower($entry['task_title'].' '.$entry['goal_title'].' '.($entry['reflection'] ?? ''));

                        return str_contains($haystack, $needle);
                    }

                    return true;
                }));

                if (count($entries) > 0) {
                    $filteredDays[] = [
                        'date_label' => $day['date_label'],
                        'entries' => $entries,
                    ];
                }
            }

            $days = $filteredDays;
        }

        return [
            'search' => (string) ($search ?? ''),
            'selected_goal_id' => $goalId,
            'goals' => self::goals(),
            'days' => $days,
        ];
    }

    /**
     * Antrean kartu Ulasan (Flashcard) hari ini.
     *
     * @return array<string, mixed>
     */
    public static function reviews(bool $empty = false): array
    {
        $cards = $empty ? [] : [
            [
                'id' => 1,
                'question' => 'Apa fungsi eager loading (with / withCount) di Laravel?',
                'answer' => 'Mengambil relasi dalam jumlah query minimum agar terhindar dari masalah N+1 query.',
                'topic_title' => 'Migration dan Eloquent',
                'interval_days' => 1,
                'next_review_at' => '20 Des 2026',
            ],
            [
                'id' => 2,
                'question' => 'Bagaimana aturan dasar autoloading PSR-4 di Composer?',
                'answer' => 'Prefix namespace dipetakan langsung ke direktori dasar sehingga nama class sesuai dengan path file.',
                'topic_title' => 'Dasar PHP Modern',
                'interval_days' => 3,
                'next_review_at' => '20 Des 2026',
            ],
            [
                'id' => 3,
                'question' => 'Berapa rasio kontras minimum WCAG AA untuk teks normal?',
                'answer' => 'Minimal 4.5:1 antara warna teks dan latar belakangnya.',
                'topic_title' => 'Hierarki Tipografi',
                'interval_days' => 7,
                'next_review_at' => '20 Des 2026',
            ],
        ];

        return [
            'due_count' => count($cards),
            'completed_today' => $empty ? 3 : 1,
            'cards' => $cards,
        ];
    }
}
