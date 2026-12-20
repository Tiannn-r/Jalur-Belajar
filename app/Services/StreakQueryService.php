<?php

namespace App\Services;

use App\Models\DailyActivity;
use App\Models\RestDay;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Layanan query efisien (tanpa N+1) untuk mengambil status streak, pet,
 * dan kalender aktivitas 12 minggu milik pengguna.
 */
class StreakQueryService
{
    public function __construct(
        private readonly StreakCalculator $calculator,
        private readonly PetState $petState,
        private readonly RestDayService $restDayService,
        private readonly BadgeAwarder $badgeAwarder,
    ) {}

    /**
     * Ambil ringkasan streak + pet untuk Dashboard & respons finish sesi (2 query ringan).
     *
     * @return array<string, mixed>
     */
    public function forUser(User $user, ?Carbon $referenceNow = null): array
    {
        $tz = $user->effectiveTimezone();
        $today = ($referenceNow ? $referenceNow->copy()->timezone($tz) : Carbon::now($tz))->toDateString();

        // Query 1: semua tanggal menyala (total tasks_completed >= 1 per tanggal)
        $litDates = DailyActivity::query()
            ->where('user_id', $user->id)
            ->select('activity_date')
            ->groupBy('activity_date')
            ->havingRaw('SUM(tasks_completed) >= 1')
            ->pluck('activity_date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->all();

        // Query 2: semua tanggal hari istirahat aktif
        $restRows = RestDay::query()
            ->where('user_id', $user->id)
            ->where('status', RestDay::STATUS_ACTIVE)
            ->get(['id', 'rest_date']);

        $restDates = $restRows->map(fn (RestDay $r) => $r->rest_date->toDateString())->all();
        $todayRest = $restRows->first(fn (RestDay $r) => $r->rest_date->toDateString() === $today);

        $streak = $this->calculator->calculate($litDates, $restDates, $today);
        $pet = $this->petState->resolve($streak);

        return [
            'current' => $streak['current'],
            'longest' => $streak['longest'],
            'is_lit_today' => $streak['is_lit_today'],
            'status' => $streak['status'],
            'is_rest_day_today' => $streak['is_rest_day_today'],
            'today_rest_day_id' => $todayRest?->id,
            'pet' => $pet,
        ];
    }

    /**
     * Susun payload lengkap halaman /streak sesuai kontrak PLAN.md Bagian 3.6.
     *
     * @return array<string, mixed>
     */
    public function streakPageData(User $user): array
    {
        $streak = $this->forUser($user);
        $restSummary = $this->restDayService->summaryForUser($user);
        $calendarWeeks = $this->buildCalendar12Weeks($user);
        $badges = $this->badgeAwarder->listForUser($user);

        $tz = $user->effectiveTimezone();
        $todayStr = Carbon::now($tz)->toDateString();

        return [
            'streak' => $streak,
            'rest_day' => [
                'weekly_limit' => $restSummary['weekly_limit'],
                'used_this_week' => $restSummary['used_this_week'],
                'remaining_this_week' => $restSummary['remaining_this_week'],
                'today_date' => $todayStr,
                'upcoming' => $restSummary['upcoming'],
            ],
            'calendar_weeks' => $calendarWeeks,
            'badges' => $badges,
        ];
    }

    /**
     * Kalender 12 minggu (84 hari, Senin–Minggu) dengan 2 query agregat.
     *
     * @return array<int, array<int, array{date: string, state: string, minutes: int, tasks_completed: int}>>
     */
    public function buildCalendar12Weeks(User $user): array
    {
        $tz = $user->effectiveTimezone();
        $today = Carbon::now($tz)->startOfDay();

        // Akhir kalender: hari Minggu pada minggu berjalan; awal: 11 minggu sebelumnya hari Senin (total 84 hari)
        $endDate = $today->copy()->endOfWeek(Carbon::SUNDAY)->startOfDay();
        $startDate = $endDate->copy()->subDays(83);

        $activities = DailyActivity::query()
            ->where('user_id', $user->id)
            ->whereDate('activity_date', '>=', $startDate->toDateString())
            ->whereDate('activity_date', '<=', $endDate->toDateString())
            ->select(
                'activity_date',
                DB::raw('SUM(minutes) as total_minutes'),
                DB::raw('SUM(tasks_completed) as total_tasks')
            )
            ->groupBy('activity_date')
            ->get()
            ->keyBy(fn ($row) => Carbon::parse($row->activity_date)->toDateString());

        $restDates = RestDay::query()
            ->where('user_id', $user->id)
            ->where('status', RestDay::STATUS_ACTIVE)
            ->whereDate('rest_date', '>=', $startDate->toDateString())
            ->whereDate('rest_date', '<=', $endDate->toDateString())
            ->pluck('rest_date')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->flip()
            ->all();

        $weeks = [];
        $cursor = $startDate->copy();

        for ($w = 0; $w < 12; $w++) {
            $week = [];
            for ($d = 0; $d < 7; $d++) {
                $dateStr = $cursor->toDateString();
                $act = $activities->get($dateStr);
                $minutes = $act ? (int) $act->total_minutes : 0;
                $tasksCompleted = $act ? (int) $act->total_tasks : 0;

                if ($tasksCompleted >= 1) {
                    $state = 'lit';
                } elseif (isset($restDates[$dateStr])) {
                    $state = 'rest';
                } else {
                    $state = 'empty';
                }

                $week[] = [
                    'date' => $dateStr,
                    'label' => $cursor->copy()->locale('id')->translatedFormat('d M Y'),
                    'state' => $state,
                    'minutes' => $minutes,
                    'tasks_completed' => $tasksCompleted,
                ];

                $cursor->addDay();
            }
            $weeks[] = $week;
        }

        return $weeks;
    }
}
