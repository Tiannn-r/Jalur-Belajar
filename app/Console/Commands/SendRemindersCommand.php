<?php

namespace App\Console\Commands;

use App\Services\ReminderService;
use Illuminate\Console\Command;

class SendRemindersCommand extends Command
{
    protected $signature = 'reminders:send';

    protected $description = 'Mengirim pengingat belajar harian dan peringatan streak terancam sesuai zona waktu pengguna.';

    public function handle(ReminderService $reminderService): int
    {
        $result = $reminderService->processDueReminders();

        $this->info(
            "Pengingat terkirim — Harian: {$result['daily_sent']}, Streak terancam: {$result['streak_risk_sent']}"
        );

        return self::SUCCESS;
    }
}
