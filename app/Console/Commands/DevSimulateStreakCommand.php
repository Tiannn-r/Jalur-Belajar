<?php

namespace App\Console\Commands;

use App\Models\DailyActivity;
use App\Models\Goal;
use App\Models\RestDay;
use App\Models\User;
use App\Services\StreakQueryService;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Perintah khusus pengembangan lokal (Tahap 4) untuk mensimulasikan skenario
 * pergantian hari, streak menyala, menunggu, hari istirahat, dan streak putus.
 */
class DevSimulateStreakCommand extends Command
{
    protected $signature = 'dev:simulate-streak
        {email=demo@jalurbelajar.test : Email akun lokal yang ingin disimulasikan}
        {--scenario=broken : Skenario: lit | waiting | broken | rest}';

    protected $description = '[Lokal saja] Simulasikan pergantian hari dan kondisi streak pada akun lokal.';

    public function handle(StreakQueryService $streakQuery): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Perintah ini hanya boleh dijalankan di lingkungan lokal atau testing.');

            return self::FAILURE;
        }

        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('Pengguna tidak ditemukan.');

            return self::FAILURE;
        }

        $goal = $user->goals()->first() ?? Goal::factory()->create(['user_id' => $user->id]);
        $tz = $user->effectiveTimezone();
        $today = Carbon::now($tz)->startOfDay();
        $scenario = (string) $this->option('scenario');

        // Bersihkan aktivitas 10 hari terakhir agar pola simulasi tegas
        DailyActivity::where('user_id', $user->id)
            ->whereDate('activity_date', '>=', $today->copy()->subDays(10)->toDateString())
            ->delete();
        RestDay::where('user_id', $user->id)
            ->whereDate('rest_date', '>=', $today->copy()->subDays(10)->toDateString())
            ->delete();

        $seedDays = function (array $offsets) use ($user, $goal, $today): void {
            foreach ($offsets as $offset) {
                DailyActivity::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'goal_id' => $goal->id,
                        'activity_date' => $today->copy()->subDays($offset)->toDateString(),
                    ],
                    ['minutes' => 30, 'tasks_completed' => 1, 'sessions_count' => 1]
                );
            }
        };

        match ($scenario) {
            'lit' => $seedDays([0, 1, 2, 3, 4]),
            'waiting' => $seedDays([1, 2, 3, 4]),
            'rest' => (function () use ($seedDays, $user, $today): void {
                $seedDays([1, 2, 3]);
                RestDay::create([
                    'user_id' => $user->id,
                    'rest_date' => $today->toDateString(),
                    'status' => RestDay::STATUS_ACTIVE,
                ]);
            })(),
            default => $seedDays([2, 3, 4, 5]), // kemarin kosong -> putus tepat pukul 00:00 hari ini
        };

        $summary = $streakQuery->forUser($user);
        $this->info("Simulasi '{$scenario}' diterapkan pada {$user->email}:");
        $this->line("  Streak saat ini : {$summary['current']} hari");
        $this->line("  Rekor terpanjang: {$summary['longest']} hari");
        $this->line("  Status          : {$summary['status']}");
        $this->line("  Pet             : {$summary['pet']['stage']} ({$summary['pet']['mood']})");

        return self::SUCCESS;
    }
}
