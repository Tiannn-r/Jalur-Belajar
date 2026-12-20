<?php

namespace App\Services;

use App\Models\DailyActivity;
use App\Models\StudySession;
use App\Models\User;
use Carbon\Carbon;

/**
 * Menghitung ulang agregat aktivitas harian (`daily_activities`) per pengguna, tujuan,
 * dan tanggal lokal zona waktu pengguna setiap kali sesi dijeda, selesai, atau dibuang.
 */
class ActivityRecorder
{
    public function recalculateForDate(User $user, int $goalId, string $localDate): DailyActivity
    {
        $tz = $user->effectiveTimezone();
        $appTz = config('app.timezone', 'Asia/Jakarta');
        // Konversi batas hari lokal pengguna ke zona waktu penyimpanan database (APP_TIMEZONE)
        $dayStartDb = Carbon::createFromFormat('Y-m-d', $localDate, $tz)->startOfDay()->timezone($appTz);
        $dayEndDb = Carbon::createFromFormat('Y-m-d', $localDate, $tz)->endOfDay()->timezone($appTz);

        // Ambil seluruh sesi tersimpan (paused / completed) yang selesai/dijeda pada rentang tanggal lokal ini
        $sessions = StudySession::query()
            ->where('user_id', $user->id)
            ->where('goal_id', $goalId)
            ->whereIn('status', [StudySession::STATUS_PAUSED, StudySession::STATUS_COMPLETED])
            ->where(function ($query) use ($dayStartDb, $dayEndDb) {
                $query->whereBetween('ended_at', [$dayStartDb, $dayEndDb])
                    ->orWhere(function ($q) use ($dayStartDb, $dayEndDb) {
                        $q->whereNull('ended_at')
                            ->whereBetween('started_at', [$dayStartDb, $dayEndDb]);
                    });
            })
            ->get(['status', 'active_seconds']);

        $totalSeconds = (int) $sessions->sum('active_seconds');
        $minutes = $totalSeconds > 0 ? max(1, (int) round($totalSeconds / 60)) : 0;
        $tasksCompleted = $sessions->where('status', StudySession::STATUS_COMPLETED)->count();
        $sessionsCount = $sessions->count();

        $existing = DailyActivity::query()
            ->where('user_id', $user->id)
            ->where('goal_id', $goalId)
            ->whereDate('activity_date', $localDate)
            ->first();

        if ($existing) {
            $existing->update([
                'minutes' => $minutes,
                'tasks_completed' => $tasksCompleted,
                'sessions_count' => $sessionsCount,
            ]);

            return $existing->fresh();
        }

        return DailyActivity::create([
            'user_id' => $user->id,
            'goal_id' => $goalId,
            'activity_date' => $localDate,
            'minutes' => $minutes,
            'tasks_completed' => $tasksCompleted,
            'sessions_count' => $sessionsCount,
        ]);
    }
}
