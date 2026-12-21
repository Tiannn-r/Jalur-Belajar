<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Pengaturan Nilai Sistem JalurBelajar
    |--------------------------------------------------------------------------
    | Seluruh batas dan nilai default aplikasi dipusatkan di file ini (tidak
    | memakai halaman admin). Rahasia seperti kunci VAPID tetap berada di .env.
    */

    'session' => [
        // Interval pengiriman heartbeat dari browser ke server (detik)
        'heartbeat_interval_seconds' => (int) env('JB_HEARTBEAT_SECONDS', 30),

        // Batas waktu tanpa heartbeat sebelum sesi dijeda otomatis (menit)
        'autopause_minutes' => (int) env('JB_AUTOPAUSE_MINUTES', 2),
    ],

    'rest_days' => [
        // Kuota maksimal hari istirahat per minggu (Senin sampai Minggu)
        'weekly_limit' => (int) env('JB_REST_DAY_WEEKLY_LIMIT', 2),
    ],

    'badges' => [
        // Ambang hari beruntun untuk pemberian lencana streak permanen
        'thresholds' => [3, 7, 14, 30, 60, 100, 200, 365],
    ],

    'reminders' => [
        // Jam pengingat belajar harian & peringatan streak terancam default (HH:MM)
        'default_daily_time' => env('JB_DEFAULT_DAILY_REMINDER', '19:00'),
        'default_streak_risk_time' => env('JB_DEFAULT_STREAK_RISK_REMINDER', '21:00'),
    ],

    'import' => [
        // Batas maksimal item dalam satu kali proses import roadmap
        'max_stages' => (int) env('JB_IMPORT_MAX_STAGES', 20),
        'max_topics' => (int) env('JB_IMPORT_MAX_TOPICS', 300),
        'max_tasks' => (int) env('JB_IMPORT_MAX_TASKS', 1000),
    ],

    'flashcards' => [
        // Interval jadwal ulang kartu ulasan (dalam hari)
        'intervals' => [1, 3, 7, 14, 30],
    ],
];
