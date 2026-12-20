<?php

namespace App\Services;

/**
 * Menentukan tahap evolusi dan suasana visual hewan peliharaan (pet)
 * berdasarkan angka streak dan status hari ini.
 */
class PetState
{
    public const STAGE_TELUR = 'telur';
    public const STAGE_ANAK = 'anak';
    public const STAGE_REMAJA = 'remaja';
    public const STAGE_DEWASA = 'dewasa';
    public const STAGE_LEGENDARIS = 'legendaris';

    public const MOOD_CERIA = 'ceria';
    public const MOOD_MENUNGGU = 'menunggu';
    public const MOOD_TIDUR = 'tidur';
    public const MOOD_SEDIH = 'sedih';

    /**
     * @param array{current: int, is_lit_today: bool, is_rest_day_today?: bool, status: string} $streakData
     * @return array{stage: string, mood: string, label: string}
     */
    public function resolve(array $streakData): array
    {
        $current = max(0, (int) ($streakData['current'] ?? 0));
        $isLitToday = (bool) ($streakData['is_lit_today'] ?? false);
        $isRestToday = (bool) ($streakData['is_rest_day_today'] ?? false);
        $status = (string) ($streakData['status'] ?? StreakCalculator::STATUS_BELUM_MENYALA);

        $stage = $this->stageFor($current);
        $mood = $this->moodFor($isLitToday, $isRestToday, $status);

        return [
            'stage' => $stage,
            'mood' => $mood,
            'label' => $this->accessibleLabel($stage, $mood, $current),
        ];
    }

    public function stageFor(int $streakDays): string
    {
        return match (true) {
            $streakDays <= 0 => self::STAGE_TELUR,
            $streakDays <= 6 => self::STAGE_ANAK,
            $streakDays <= 29 => self::STAGE_REMAJA,
            $streakDays <= 99 => self::STAGE_DEWASA,
            default => self::STAGE_LEGENDARIS,
        };
    }

    public function moodFor(bool $isLitToday, bool $isRestToday, string $status): string
    {
        if ($isRestToday && ! $isLitToday) {
            return self::MOOD_TIDUR;
        }

        if ($isLitToday) {
            return self::MOOD_CERIA;
        }

        if ($status === StreakCalculator::STATUS_PUTUS) {
            return self::MOOD_SEDIH;
        }

        return self::MOOD_MENUNGGU;
    }

    private function accessibleLabel(string $stage, string $mood, int $current): string
    {
        $stageText = match ($stage) {
            self::STAGE_TELUR => 'telur',
            self::STAGE_ANAK => 'anak',
            self::STAGE_REMAJA => 'remaja',
            self::STAGE_DEWASA => 'dewasa',
            self::STAGE_LEGENDARIS => 'legendaris',
            default => 'telur',
        };

        return match ($mood) {
            self::MOOD_CERIA => "Pet {$stageText} ceria dengan api streak menyala {$current} hari",
            self::MOOD_TIDUR => "Pet {$stageText} sedang tidur pada hari istirahat (streak {$current} hari terjaga)",
            self::MOOD_SEDIH => 'Pet kembali ke telur dengan ekspresi sedih karena streak putus',
            default => $current > 0
                ? "Pet {$stageText} menunggu streak hari ini dinyalakan (streak saat ini {$current} hari)"
                : 'Pet telur menunggu sub-tugas pertama diselesaikan hari ini',
        };
    }
}
