<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserBadge;

/**
 * Mengelola pemberian lencana streak permanen (3, 7, 14, 30, 60, 100, 200, 365 hari).
 * Lencana hanya diberikan sekali dan tetap tersimpan walaupun streak putus di kemudian hari.
 */
class BadgeAwarder
{
    /** @var array<int, int> */
    public const THRESHOLDS = [3, 7, 14, 30, 60, 100, 200, 365];

    /**
     * Ambil daftar ambang lencana streak dari config/jalurbelajar.php.
     *
     * @return array<int, int>
     */
    public function thresholds(): array
    {
        $configured = config('jalurbelajar.badges.thresholds', self::THRESHOLDS);
        if (! is_array($configured) || $configured === []) {
            return self::THRESHOLDS;
        }

        $days = array_values(array_unique(array_map('intval', $configured)));
        sort($days);

        return $days;
    }

    /**
     * Evaluasi dan berikan lencana baru jika streak mencapai ambang batas.
     *
     * @return array<int, array{code: string, label: string, threshold_days: int}>
     */
    public function awardForStreak(User $user, int $currentStreak): array
    {
        $thresholds = $this->thresholds();
        if ($currentStreak < $thresholds[0]) {
            return [];
        }

        $existingCodes = $user->badges()->pluck('badge_code')->all();
        $existingMap = array_fill_keys($existingCodes, true);
        $newlyAwarded = [];

        foreach ($thresholds as $days) {
            if ($currentStreak < $days) {
                break;
            }

            $code = "streak_{$days}";
            if (isset($existingMap[$code])) {
                continue;
            }

            $badge = UserBadge::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'badge_code' => $code,
                ],
                [
                    'threshold_days' => $days,
                    'awarded_at' => now(),
                ]
            );

            if ($badge->wasRecentlyCreated) {
                $newlyAwarded[] = [
                    'code' => $code,
                    'label' => "{$days} Hari Beruntun",
                    'threshold_days' => $days,
                ];
            }
        }

        return $newlyAwarded;
    }

    /**
     * Format daftar seluruh 8 lencana untuk halaman Streak sesuai kontrak PLAN.md.
     *
     * @return array<int, array{code: string, threshold_days: int, label: string, unlocked: bool, awarded_at: ?string}>
     */
    public function listForUser(User $user): array
    {
        $owned = $user->badges()->get()->keyBy('badge_code');
        $tz = $user->effectiveTimezone();

        $result = [];
        foreach ($this->thresholds() as $days) {
            $code = "streak_{$days}";
            /** @var UserBadge|null $badge */
            $badge = $owned->get($code);

            $result[] = [
                'code' => $code,
                'threshold_days' => $days,
                'label' => "{$days} Hari",
                'unlocked' => $badge !== null,
                'awarded_at' => $badge?->awarded_at?->timezone($tz)->translatedFormat('d M Y'),
            ];
        }

        return $result;
    }
}
