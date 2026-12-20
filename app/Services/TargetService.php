<?php

namespace App\Services;

use App\Models\DailyActivity;
use App\Models\Target;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Mengelola target belajar (harian, mingguan, bulanan, tahunan),
 * baik global maupun per tujuan, berulang atau satu periode,
 * dengan perhitungan progres periode berjalan berbasis zona waktu pengguna.
 */
class TargetService
{
    /**
     * Buat target baru; jika satu periode (is_recurring = false) tanpa tanggal eksplisit,
     * isi otomatis rentang periode berjalan sesuai zona waktu pengguna.
     *
     * @param array<string, mixed> $data
     */
    public function create(User $user, array $data): Target
    {
        $isRecurring = (bool) ($data['is_recurring'] ?? true);
        $periodStart = $data['period_start'] ?? null;
        $periodEnd = $data['period_end'] ?? null;

        if (! $isRecurring && (! $periodStart || ! $periodEnd)) {
            [$start, $end] = $this->currentPeriodBounds($data['period_type'], $user->effectiveTimezone());
            $periodStart ??= $start->toDateString();
            $periodEnd ??= $end->toDateString();
        }

        return Target::create([
            'user_id' => $user->id,
            'goal_id' => $data['goal_id'] ?? null,
            'title' => isset($data['title']) && trim((string) $data['title']) !== '' ? trim((string) $data['title']) : null,
            'period_type' => $data['period_type'],
            'metric_type' => $data['metric_type'],
            'target_value' => (int) $data['target_value'],
            'is_recurring' => $isRecurring,
            'period_start' => $isRecurring ? null : $periodStart,
            'period_end' => $isRecurring ? null : $periodEnd,
            'is_active' => true,
        ]);
    }

    /**
     * Ambil daftar target aktif pengguna beserta progres periode berjalan (hemat query, tanpa N+1).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listForUser(User $user, ?string $periodFilter = null, ?Carbon $referenceDate = null): array
    {
        $tz = $user->effectiveTimezone();
        $now = ($referenceDate ?? now())->copy()->timezone($tz);

        $query = $user->targets()
            ->where('is_active', true)
            ->with(['goal:id,title'])
            ->orderByRaw("CASE period_type WHEN 'daily' THEN 1 WHEN 'weekly' THEN 2 WHEN 'monthly' THEN 3 WHEN 'yearly' THEN 4 ELSE 5 END")
            ->orderBy('id');

        if ($periodFilter !== null && in_array($periodFilter, Target::PERIODS, true)) {
            $query->where('period_type', $periodFilter);
        }

        /** @var Collection<int, Target> $targets */
        $targets = $query->get();
        if ($targets->isEmpty()) {
            return [];
        }

        // Hitung rentang tanggal efektif tiap target agar seluruh aktivitas dapat diambil dalam 1 query saja
        $boundsByTarget = [];
        $minDate = null;
        $maxDate = null;

        foreach ($targets as $target) {
            [$start, $end] = $this->resolveBounds($target, $now);
            $boundsByTarget[$target->id] = [$start, $end];

            $startStr = $start->toDateString();
            $endStr = $end->toDateString();
            if ($minDate === null || $startStr < $minDate) {
                $minDate = $startStr;
            }
            if ($maxDate === null || $endStr > $maxDate) {
                $maxDate = $endStr;
            }
        }

        // 1 query untuk seluruh daily_activities pada rentang target yang dibutuhkan
        $activities = DailyActivity::query()
            ->where('user_id', $user->id)
            ->whereDate('activity_date', '>=', $minDate)
            ->whereDate('activity_date', '<=', $maxDate)
            ->get(['goal_id', 'activity_date', 'minutes', 'tasks_completed']);

        return $targets->map(function (Target $target) use ($boundsByTarget, $activities): array {
            [$start, $end] = $boundsByTarget[$target->id];
            $startStr = $start->toDateString();
            $endStr = $end->toDateString();

            $matching = $activities->filter(function (DailyActivity $a) use ($target, $startStr, $endStr): bool {
                $dateStr = $a->activity_date->toDateString();
                if ($dateStr < $startStr || $dateStr > $endStr) {
                    return false;
                }
                if ($target->goal_id !== null && $a->goal_id !== $target->goal_id) {
                    return false;
                }

                return true;
            });

            $currentValue = $target->metric_type === Target::METRIC_MINUTES
                ? (int) $matching->sum('minutes')
                : (int) $matching->sum('tasks_completed');

            $targetValue = max(1, (int) $target->target_value);
            $percent = (int) min(100, round(($currentValue / $targetValue) * 100));

            return [
                'id' => $target->id,
                'title' => $target->title ?: $this->defaultTitle($target),
                'period_type' => $target->period_type,
                'period_label' => $this->periodLabel($target, $start, $end),
                'metric_type' => $target->metric_type,
                'metric_label' => $target->metric_type === Target::METRIC_MINUTES ? 'menit' : 'sub-tugas',
                'target_value' => $targetValue,
                'current_value' => $currentValue,
                'percent' => $percent,
                'goal_id' => $target->goal_id,
                'goal_title' => $target->goal?->title ?? 'Semua tujuan',
                'is_recurring' => (bool) $target->is_recurring,
                'period_start' => $startStr,
                'period_end' => $endStr,
            ];
        })->values()->all();
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function currentPeriodBounds(string $periodType, string $tz, ?Carbon $reference = null): array
    {
        $now = ($reference ?? now())->copy()->timezone($tz)->startOfDay();

        return match ($periodType) {
            Target::PERIOD_DAILY => [$now->copy(), $now->copy()],
            Target::PERIOD_WEEKLY => [$now->copy()->startOfWeek(Carbon::MONDAY), $now->copy()->endOfWeek(Carbon::SUNDAY)->startOfDay()],
            Target::PERIOD_MONTHLY => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()->startOfDay()],
            Target::PERIOD_YEARLY => [$now->copy()->startOfYear(), $now->copy()->endOfYear()->startOfDay()],
            default => [$now->copy(), $now->copy()],
        };
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveBounds(Target $target, Carbon $now): array
    {
        if (! $target->is_recurring && $target->period_start && $target->period_end) {
            return [
                $target->period_start->copy()->startOfDay(),
                $target->period_end->copy()->startOfDay(),
            ];
        }

        return $this->currentPeriodBounds($target->period_type, $now->timezoneName, $now);
    }

    private function defaultTitle(Target $target): string
    {
        $unit = $target->metric_type === Target::METRIC_MINUTES ? 'menit belajar' : 'sub-tugas selesai';
        $period = match ($target->period_type) {
            Target::PERIOD_DAILY => 'harian',
            Target::PERIOD_WEEKLY => 'mingguan',
            Target::PERIOD_MONTHLY => 'bulanan',
            Target::PERIOD_YEARLY => 'tahunan',
            default => '',
        };

        return "Target {$period}: {$target->target_value} {$unit}";
    }

    private function periodLabel(Target $target, Carbon $start, Carbon $end): string
    {
        $base = match ($target->period_type) {
            Target::PERIOD_DAILY => 'Harian',
            Target::PERIOD_WEEKLY => 'Mingguan',
            Target::PERIOD_MONTHLY => 'Bulanan',
            Target::PERIOD_YEARLY => 'Tahunan',
            default => 'Periode',
        };

        if ($target->is_recurring) {
            return $base;
        }

        $range = match ($target->period_type) {
            Target::PERIOD_MONTHLY => $start->copy()->locale('id')->translatedFormat('M Y'),
            Target::PERIOD_YEARLY => $start->format('Y'),
            default => $start->copy()->locale('id')->translatedFormat('d M').'–'.$end->copy()->locale('id')->translatedFormat('d M Y'),
        };

        return "{$base} ({$range})";
    }
}
