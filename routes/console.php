<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jadwal wajib Paket A — dijalankan setiap menit oleh cron (`php artisan schedule:run`)
Schedule::command('sessions:autopause')->everyMinute()->withoutOverlapping();
Schedule::command('reminders:send')->everyMinute()->withoutOverlapping();

// Jadwal Paket B — evaluasi email ringkasan mingguan tiap jam sesuai zona waktu pengguna
Schedule::command('summaries:send-weekly')->hourly()->withoutOverlapping();
