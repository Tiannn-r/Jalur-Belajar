<?php

namespace App\Services;

use Carbon\CarbonImmutable;

/**
 * Service murni (tanpa akses database) untuk menghitung streak global pengguna.
 * Aturan:
 * - Hari menyala jika pada tanggal itu minimal 1 sub-tugas selesai lewat sesi fokus.
 * - Hari istirahat tidak memutus dan tidak menambah streak.
 * - Jika 1 hari penuh kosong (bukan menyala dan bukan istirahat), streak putus tepat pukul 00:00 hari berikutnya.
 */
class StreakCalculator
{
    public const STATUS_MENYALA = 'menyala';
    public const STATUS_BELUM_MENYALA = 'belum menyala';
    public const STATUS_ISTIRAHAT = 'istirahat';
    public const STATUS_PUTUS = 'putus';

    /**
     * @param array<int, string> $litDates Daftar tanggal menyala (format Y-m-d)
     * @param array<int, string> $restDates Daftar tanggal hari istirahat aktif (format Y-m-d)
     * @param string $today Tanggal hari ini sesuai zona waktu pengguna (format Y-m-d)
     * @return array{
     *     current: int,
     *     longest: int,
     *     is_lit_today: bool,
     *     is_rest_day_today: bool,
     *     status: string
     * }
     */
    public function calculate(array $litDates, array $restDates, string $today): array
    {
        $litSet = array_fill_keys(array_values(array_unique($litDates)), true);
        $restSet = array_fill_keys(array_values(array_unique($restDates)), true);

        $todayDate = CarbonImmutable::createFromFormat('Y-m-d', $today)->startOfDay();
        $isLitToday = isset($litSet[$today]);
        $isRestToday = ! $isLitToday && isset($restSet[$today]);

        // Hitung streak aktif saat ini dengan berjalan mundur hari demi hari
        $current = 0;
        $cursor = $isLitToday ? $todayDate : $todayDate->subDay();

        // Batas pengaman iterasi agar tidak mungkin loop tak terbatas
        $maxSteps = count($litSet) + count($restSet) + 5;
        $steps = 0;
        while ($steps < $maxSteps) {
            $key = $cursor->toDateString();

            if (isset($litSet[$key])) {
                $current++;
                $cursor = $cursor->subDay();
                $steps++;
                continue;
            }

            if (isset($restSet[$key])) {
                // Hari istirahat tidak menambah dan tidak memutus streak
                $cursor = $cursor->subDay();
                $steps++;
                continue;
            }

            break;
        }

        // Hitung rekor terpanjang sepanjang riwayat
        $longest = $this->calculateLongest($litSet, $restSet);
        if ($current > $longest) {
            $longest = $current;
        }

        // Tentukan status streak hari ini
        if ($isLitToday) {
            $status = self::STATUS_MENYALA;
        } elseif ($isRestToday) {
            $status = self::STATUS_ISTIRAHAT;
        } elseif ($current > 0) {
            $status = self::STATUS_BELUM_MENYALA;
        } elseif ($longest > 0) {
            $status = self::STATUS_PUTUS;
        } else {
            $status = self::STATUS_BELUM_MENYALA;
        }

        return [
            'current' => $current,
            'longest' => $longest,
            'is_lit_today' => $isLitToday,
            'is_rest_day_today' => $isRestToday,
            'status' => $status,
        ];
    }

    /**
     * @param array<string, bool> $litSet
     * @param array<string, bool> $restSet
     */
    private function calculateLongest(array $litSet, array $restSet): int
    {
        if ($litSet === []) {
            return 0;
        }

        $sortedLitDates = array_keys($litSet);
        sort($sortedLitDates);

        $start = CarbonImmutable::createFromFormat('Y-m-d', $sortedLitDates[0])->startOfDay();
        $end = CarbonImmutable::createFromFormat('Y-m-d', $sortedLitDates[count($sortedLitDates) - 1])->startOfDay();

        $longest = 0;
        $run = 0;
        $cursor = $start;

        while ($cursor->lte($end)) {
            $key = $cursor->toDateString();

            if (isset($litSet[$key])) {
                $run++;
                if ($run > $longest) {
                    $longest = $run;
                }
            } elseif (! isset($restSet[$key])) {
                // Hari kosong bukan istirahat memutus rangkaian
                $run = 0;
            }

            $cursor = $cursor->addDay();
        }

        return $longest;
    }
}
