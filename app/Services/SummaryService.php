<?php

namespace App\Services;

use App\Models\DailyActivity;
use App\Models\Goal;
use App\Models\Target;
use App\Models\User;
use Carbon\Carbon;

/**
 * Menghitung ringkasan belajar untuk 4 tab (Hari ini, Minggu ini, Bulan ini, Tahun ini)
 * secara efisien langsung dari tabel `daily_activities` tanpa N+1.
 */
class SummaryService
{
    public const TAB_TODAY = 'today';
    public const TAB_WEEK = 'week';
    public const TAB_MONTH = 'month';
    public const TAB_YEAR = 'year';

    public const TABS = [
        self::TAB_TODAY,
        self::TAB_WEEK,
        self::TAB_MONTH,
        self::TAB_YEAR,
    ];

    public function __construct(
        private readonly TargetService $targetService,
    ) {}

    /**
     * Kembalikan payload halaman Ringkasan sesuai kontrak PLAN.md 3.8.
     *
     * @return array<string, mixed>
     */
    public function forTab(User $user, string $tab = self::TAB_WEEK, ?Carbon $reference = null): array
    {
        if (! in_array($tab, self::TABS, true)) {
            $tab = self::TAB_WEEK;
        }

        $tz = $user->effectiveTimezone();
        $now = ($reference ?? now())->copy()->timezone($tz)->startOfDay();

        [$start, $end, $prevStart, $prevEnd, $periodLabel, $targetPeriod] = $this->resolvePeriod($tab, $now);

        // Query periode berjalan (1 query + whereDate agar inklusif di MySQL & SQLite)
        $currentRows = DailyActivity::query()
            ->where('user_id', $user->id)
            ->whereDate('activity_date', '>=', $start->toDateString())
            ->whereDate('activity_date', '<=', $end->toDateString())
            ->get(['goal_id', 'activity_date', 'minutes', 'tasks_completed', 'sessions_count']);

        // Query periode sebelumnya untuk perbandingan (1 query agregat)
        $prevStats = DailyActivity::query()
            ->where('user_id', $user->id)
            ->whereDate('activity_date', '>=', $prevStart->toDateString())
            ->whereDate('activity_date', '<=', $prevEnd->toDateString())
            ->selectRaw('COALESCE(SUM(minutes), 0) as total_minutes, COALESCE(SUM(tasks_completed), 0) as total_tasks')
            ->first();

        $totalMinutes = (int) $currentRows->sum('minutes');
        $tasksCompleted = (int) $currentRows->sum('tasks_completed');
        $sessionsCount = (int) $currentRows->sum('sessions_count');

        // Kelompokkan per tanggal untuk menghitung hari menyala & hari terbaik
        $byDate = $currentRows->groupBy(fn (DailyActivity $r) => $r->activity_date->toDateString());
        $litDays = $byDate->filter(fn ($rows) => (int) $rows->sum('tasks_completed') >= 1)->count();

        $bestDay = null;
        if ($byDate->isNotEmpty()) {
            $bestEntry = $byDate
                ->map(fn ($rows, string $date) => ['date' => $date, 'minutes' => (int) $rows->sum('minutes')])
                ->sortByDesc('minutes')
                ->first();

            if ($bestEntry && $bestEntry['minutes'] > 0) {
                $bestDay = [
                    'date' => Carbon::createFromFormat('Y-m-d', $bestEntry['date'], $tz)->locale('id')->translatedFormat('d M Y'),
                    'minutes' => $bestEntry['minutes'],
                ];
            }
        }

        // Tujuan yang paling banyak dikerjakan pada periode ini
        $topGoal = null;
        $byGoal = $currentRows
            ->groupBy('goal_id')
            ->map(fn ($rows, $goalId) => ['goal_id' => (int) $goalId, 'minutes' => (int) $rows->sum('minutes')])
            ->sortByDesc('minutes')
            ->first();

        if ($byGoal && $byGoal['minutes'] > 0) {
            $goalTitle = Goal::withTrashed()->where('id', $byGoal['goal_id'])->value('title');
            if ($goalTitle) {
                $topGoal = [
                    'title' => $goalTitle,
                    'minutes' => $byGoal['minutes'],
                ];
            }
        }

        // Perbandingan dengan periode sebelumnya
        $prevMinutes = (int) ($prevStats->total_minutes ?? 0);
        $prevTasks = (int) ($prevStats->total_tasks ?? 0);

        if ($prevMinutes > 0) {
            $minutesDiffPercent = (int) round((($totalMinutes - $prevMinutes) / $prevMinutes) * 100);
        } elseif ($totalMinutes > 0) {
            $minutesDiffPercent = 100;
        } else {
            $minutesDiffPercent = 0;
        }

        $tasksDiff = $tasksCompleted - $prevTasks;

        // Progres target yang sesuai periode tab ini
        $targets = $this->targetService->listForUser($user, $targetPeriod, $now);

        return [
            'tab' => $tab,
            'period_label' => $periodLabel,
            'metrics' => [
                'total_minutes' => $totalMinutes,
                'tasks_completed' => $tasksCompleted,
                'lit_days' => $litDays,
                'sessions_count' => $sessionsCount,
                'top_goal' => $topGoal,
                'best_day' => $bestDay,
            ],
            'comparison' => [
                'minutes_diff_percent' => $minutesDiffPercent,
                'tasks_diff' => $tasksDiff,
            ],
            'targets' => $targets,
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: Carbon, 3: Carbon, 4: string, 5: string}
     */
    private function resolvePeriod(string $tab, Carbon $now): array
    {
        return match ($tab) {
            self::TAB_TODAY => [
                $now->copy(),
                $now->copy(),
                $now->copy()->subDay(),
                $now->copy()->subDay(),
                'Hari ini · '.$now->copy()->locale('id')->translatedFormat('d M Y'),
                Target::PERIOD_DAILY,
            ],
            self::TAB_MONTH => [
                $now->copy()->startOfMonth(),
                $now->copy()->endOfMonth()->startOfDay(),
                $now->copy()->subMonthNoOverflow()->startOfMonth(),
                $now->copy()->subMonthNoOverflow()->endOfMonth()->startOfDay(),
                $now->copy()->locale('id')->translatedFormat('F Y'),
                Target::PERIOD_MONTHLY,
            ],
            self::TAB_YEAR => [
                $now->copy()->startOfYear(),
                $now->copy()->endOfYear()->startOfDay(),
                $now->copy()->subYear()->startOfYear(),
                $now->copy()->subYear()->endOfYear()->startOfDay(),
                'Tahun '.$now->format('Y'),
                Target::PERIOD_YEARLY,
            ],
            default => [
                $start = $now->copy()->startOfWeek(Carbon::MONDAY),
                $end = $now->copy()->endOfWeek(Carbon::SUNDAY)->startOfDay(),
                $start->copy()->subWeek(),
                $end->copy()->subWeek(),
                'Minggu ini · '.$start->copy()->locale('id')->translatedFormat('d').'–'.$end->copy()->locale('id')->translatedFormat('d M Y'),
                Target::PERIOD_WEEKLY,
            ],
        };
    }
}
