<?php

namespace Database\Seeders;

use App\Models\DailyActivity;
use App\Models\Goal;
use App\Models\RestDay;
use App\Models\User;
use App\Models\UserBadge;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class Activity90DaysSeeder extends Seeder
{
    /**
     * Isi data aktivitas 90 hari terakhir dengan pola streak bervariasi:
     * - Periode rekor 14 hari beruntun di masa lalu (dengan 1 hari istirahat di tengahnya)
     * - Masa jeda (streak sempat putus)
     * - Streak aktif saat ini: 7 hari beruntun menyala hingga hari ini
     * - 1 hari istirahat terjadwal minggu ini (besok/lusa)
     * - Lencana permanen 3, 7, dan 14 hari sudah terbuka
     */
    public function run(?User $user = null, ?Goal $goal = null): void
    {
        $user ??= User::where('email', 'demo@jalurbelajar.test')->first();
        if (! $user) {
            return;
        }

        $goal ??= $user->goals()->orderBy('id')->first();
        if (! $goal) {
            return;
        }

        $tz = $user->effectiveTimezone();
        $today = Carbon::now($tz)->startOfDay();

        // Pola hari menyala dalam 90 hari terakhir (offset mundur dari hari ini, 0 = hari ini):
        // - 0..6: streak aktif 7 hari menyala sampai hari ini
        // - 7: kosong (pemutus dari periode sebelumnya)
        // - 20..34: rekor 14 hari menyala (dengan hari ke-26 sebagai hari istirahat sehingga tetap nyambung)
        // - 45..49, 60..64, 75..80: aktivitas sporadis sebelumnya
        $litOffsets = array_merge(
            range(0, 6),
            range(20, 25),
            range(27, 34),
            range(45, 49),
            range(60, 64),
            range(75, 80),
        );

        foreach ($litOffsets as $offset) {
            $date = $today->copy()->subDays($offset)->toDateString();
            $minutes = 25 + (($offset * 13) % 55); // 25–79 menit
            $tasksCompleted = 1 + ($offset % 2);

            $existing = DailyActivity::query()
                ->where('user_id', $user->id)
                ->where('goal_id', $goal->id)
                ->whereDate('activity_date', $date)
                ->first();

            if ($existing) {
                $existing->update([
                    'minutes' => $minutes,
                    'tasks_completed' => $tasksCompleted,
                    'sessions_count' => $tasksCompleted,
                ]);
            } else {
                DailyActivity::create([
                    'user_id' => $user->id,
                    'goal_id' => $goal->id,
                    'activity_date' => $date,
                    'minutes' => $minutes,
                    'tasks_completed' => $tasksCompleted,
                    'sessions_count' => $tasksCompleted,
                ]);
            }
        }

        // Satu hari istirahat historis yang menjaga rekor 14 hari (offset 26)
        $histRestDate = $today->copy()->subDays(26)->toDateString();
        $histRest = RestDay::where('user_id', $user->id)->whereDate('rest_date', $histRestDate)->first();
        if ($histRest) {
            $histRest->update(['status' => RestDay::STATUS_ACTIVE]);
        } else {
            RestDay::create([
                'user_id' => $user->id,
                'rest_date' => $histRestDate,
                'status' => RestDay::STATUS_ACTIVE,
            ]);
        }

        // Satu hari istirahat terjadwal dalam minggu yang sama (jika besok masih minggu ini, pakai besok)
        $endOfWeek = $today->copy()->endOfWeek(Carbon::SUNDAY);
        $upcomingRest = $today->copy()->addDay();
        if ($upcomingRest->lte($endOfWeek)) {
            $upDate = $upcomingRest->toDateString();
            $existingUp = RestDay::where('user_id', $user->id)->whereDate('rest_date', $upDate)->first();
            if ($existingUp) {
                $existingUp->update(['status' => RestDay::STATUS_ACTIVE]);
            } else {
                RestDay::create([
                    'user_id' => $user->id,
                    'rest_date' => $upDate,
                    'status' => RestDay::STATUS_ACTIVE,
                ]);
            }
        }

        // Lencana permanen (3, 7, 14 hari sudah terbuka sesuai rekor 14 hari)
        $unlockedBadges = [
            ['code' => 'streak_3', 'days' => 3, 'awarded' => $today->copy()->subDays(31)],
            ['code' => 'streak_7', 'days' => 7, 'awarded' => $today->copy()->subDays(27)],
            ['code' => 'streak_14', 'days' => 14, 'awarded' => $today->copy()->subDays(20)],
        ];

        foreach ($unlockedBadges as $badge) {
            UserBadge::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'badge_code' => $badge['code'],
                ],
                [
                    'threshold_days' => $badge['days'],
                    'awarded_at' => $badge['awarded'],
                ]
            );
        }
    }
}
