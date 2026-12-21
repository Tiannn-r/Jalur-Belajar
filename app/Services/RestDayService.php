<?php

namespace App\Services;

use App\Models\RestDay;
use App\Models\User;
use Carbon\Carbon;
use DomainException;

/**
 * Mengelola kuota dan jadwal hari istirahat (maks 2 hari per minggu, Senin–Minggu zona waktu user).
 */
class RestDayService
{
    public const WEEKLY_LIMIT = 2;

    /**
     * Ambil kuota mingguan hari istirahat dari config/jalurbelajar.php.
     */
    public function weeklyLimit(): int
    {
        return max(0, (int) config('jalurbelajar.rest_days.weekly_limit', self::WEEKLY_LIMIT));
    }

    /**
     * Tandai hari ini atau tanggal mendatang sebagai hari istirahat.
     */
    public function schedule(User $user, string $dateString): RestDay
    {
        $tz = $user->effectiveTimezone();
        $today = Carbon::now($tz)->startOfDay();
        $target = Carbon::createFromFormat('Y-m-d', $dateString, $tz)->startOfDay();

        if ($target->lt($today)) {
            throw new DomainException('Hari istirahat tidak bisa dipasang untuk tanggal yang sudah lewat.');
        }

        // Cek apakah sudah ada baris pada tanggal tersebut
        $existing = RestDay::where('user_id', $user->id)
            ->whereDate('rest_date', $target->toDateString())
            ->first();

        if ($existing && $existing->status === RestDay::STATUS_ACTIVE) {
            throw new DomainException('Tanggal tersebut sudah ditandai sebagai hari istirahat.');
        }

        if ($existing && $existing->status === RestDay::STATUS_CONVERTED_TO_LIT) {
            throw new DomainException('Kamu sudah menyelesaikan sub-tugas pada tanggal tersebut sehingga hari itu sudah menyala.');
        }

        // Hitung kuota terpakai pada minggu yang memuat tanggal target (Senin–Minggu)
        $weekStart = $target->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
        $weekEnd = $target->copy()->endOfWeek(Carbon::SUNDAY)->toDateString();

        $usedInWeek = RestDay::where('user_id', $user->id)
            ->where('status', RestDay::STATUS_ACTIVE)
            ->whereDate('rest_date', '>=', $weekStart)
            ->whereDate('rest_date', '<=', $weekEnd)
            ->count();

        $limit = $this->weeklyLimit();
        if ($usedInWeek >= $limit) {
            throw new DomainException("Kuota hari istirahat untuk minggu tersebut sudah habis (maksimal {$limit} hari per minggu).");
        }

        if ($existing) {
            $existing->update(['status' => RestDay::STATUS_ACTIVE]);

            return $existing->fresh();
        }

        return RestDay::create([
            'user_id' => $user->id,
            'rest_date' => $target->toDateString(),
            'status' => RestDay::STATUS_ACTIVE,
        ]);
    }

    /**
     * Batalkan hari istirahat sebelum hari tersebut berakhir.
     */
    public function cancel(User $user, RestDay $restDay): void
    {
        if ($restDay->user_id !== $user->id) {
            throw new DomainException('Anda tidak memiliki izin untuk membatalkan hari istirahat ini.');
        }

        $tz = $user->effectiveTimezone();
        $today = Carbon::now($tz)->startOfDay();
        $restDate = Carbon::parse($restDay->rest_date->toDateString(), $tz)->startOfDay();

        if ($restDate->lt($today)) {
            throw new DomainException('Hari istirahat yang sudah lewat tidak dapat dibatalkan.');
        }

        if ($restDay->status !== RestDay::STATUS_ACTIVE) {
            throw new DomainException('Hari istirahat ini tidak dalam status aktif.');
        }

        $restDay->update(['status' => RestDay::STATUS_CANCELLED]);
    }

    /**
     * Jika pengguna tetap menyelesaikan sub-tugas pada hari istirahat, ubah status ke converted_to_lit
     * sehingga hari itu menyala dan kuota mingguan otomatis kembali.
     */
    public function convertIfRestDay(User $user, string $localDate): bool
    {
        $updated = RestDay::where('user_id', $user->id)
            ->whereDate('rest_date', $localDate)
            ->where('status', RestDay::STATUS_ACTIVE)
            ->update(['status' => RestDay::STATUS_CONVERTED_TO_LIT]);

        return $updated > 0;
    }

    /**
     * Ringkasan kuota minggu ini dan daftar hari istirahat mendatang untuk halaman Streak & Dashboard.
     *
     * @return array{
     *     weekly_limit: int,
     *     used_this_week: int,
     *     remaining_this_week: int,
     *     is_rest_day_today: bool,
     *     today_rest_day_id: ?int,
     *     upcoming: array<int, array{id: int, rest_date: string, label: string}>
     * }
     */
    public function summaryForUser(User $user): array
    {
        $tz = $user->effectiveTimezone();
        $today = Carbon::now($tz)->startOfDay();
        $weekStart = $today->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
        $weekEnd = $today->copy()->endOfWeek(Carbon::SUNDAY)->toDateString();

        $activeRestDays = RestDay::where('user_id', $user->id)
            ->where('status', RestDay::STATUS_ACTIVE)
            ->whereDate('rest_date', '>=', $weekStart)
            ->orderBy('rest_date')
            ->get();

        $usedThisWeek = $activeRestDays
            ->filter(fn (RestDay $r) => $r->rest_date->toDateString() >= $weekStart && $r->rest_date->toDateString() <= $weekEnd)
            ->count();

        $todayStr = $today->toDateString();
        /** @var RestDay|null $todayRest */
        $todayRest = $activeRestDays->first(fn (RestDay $r) => $r->rest_date->toDateString() === $todayStr);

        $upcoming = $activeRestDays
            ->filter(fn (RestDay $r) => $r->rest_date->toDateString() >= $todayStr)
            ->map(fn (RestDay $r) => [
                'id' => $r->id,
                'rest_date' => $r->rest_date->toDateString(),
                'label' => $r->rest_date->copy()->locale('id')->translatedFormat('D, d M Y'),
            ])
            ->values()
            ->all();

        $limit = $this->weeklyLimit();

        return [
            'weekly_limit' => $limit,
            'used_this_week' => $usedThisWeek,
            'remaining_this_week' => max(0, $limit - $usedThisWeek),
            'is_rest_day_today' => $todayRest !== null,
            'today_rest_day_id' => $todayRest?->id,
            'upcoming' => $upcoming,
        ];
    }
}
