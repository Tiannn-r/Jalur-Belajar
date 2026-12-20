<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BadgeAwarder;
use App\Services\PetState;
use App\Services\StreakCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PetStateAndBadgeAwarderTest extends TestCase
{
    use RefreshDatabase;

    public function test_batas_tiap_tahap_pet_dan_suasana_terpetakan_akurat(): void
    {
        $pet = new PetState();

        // Batas 5 tahap: 0 (telur), 1-6 (anak), 7-29 (remaja), 30-99 (dewasa), 100+ (legendaris)
        $this->assertSame('telur', $pet->stageFor(0));
        $this->assertSame('anak', $pet->stageFor(1));
        $this->assertSame('anak', $pet->stageFor(6));
        $this->assertSame('remaja', $pet->stageFor(7));
        $this->assertSame('remaja', $pet->stageFor(29));
        $this->assertSame('dewasa', $pet->stageFor(30));
        $this->assertSame('dewasa', $pet->stageFor(99));
        $this->assertSame('legendaris', $pet->stageFor(100));

        // 4 suasana + teks alternatif tidak kosong
        $ceria = $pet->resolve(['current' => 7, 'is_lit_today' => true, 'is_rest_day_today' => false, 'status' => StreakCalculator::STATUS_MENYALA]);
        $this->assertSame('remaja', $ceria['stage']);
        $this->assertSame('ceria', $ceria['mood']);
        $this->assertNotEmpty($ceria['label']);

        $menunggu = $pet->resolve(['current' => 5, 'is_lit_today' => false, 'is_rest_day_today' => false, 'status' => StreakCalculator::STATUS_BELUM_MENYALA]);
        $this->assertSame('menunggu', $menunggu['mood']);

        $tidur = $pet->resolve(['current' => 10, 'is_lit_today' => false, 'is_rest_day_today' => true, 'status' => StreakCalculator::STATUS_ISTIRAHAT]);
        $this->assertSame('tidur', $tidur['mood']);

        $sedih = $pet->resolve(['current' => 0, 'is_lit_today' => false, 'is_rest_day_today' => false, 'status' => StreakCalculator::STATUS_PUTUS]);
        $this->assertSame('telur', $sedih['stage']);
        $this->assertSame('sedih', $sedih['mood']);
    }

    public function test_lencana_diberikan_di_semua_ambang_tidak_ganda_dan_permanen_saat_streak_putus(): void
    {
        $user = User::factory()->create();
        $awarder = app(BadgeAwarder::class);

        // Di bawah 3 hari belum ada lencana
        $this->assertSame([], $awarder->awardForStreak($user, 2));

        // Capai 7 hari -> dapat streak_3 dan streak_7
        $first = $awarder->awardForStreak($user, 7);
        $this->assertCount(2, $first);

        // Dipanggil ulang di 7 hari -> tidak diberikan dua kali
        $duplicate = $awarder->awardForStreak($user, 7);
        $this->assertCount(0, $duplicate);

        // Capai 365 hari -> seluruh 8 lencana terbuka
        $rest = $awarder->awardForStreak($user, 365);
        $this->assertCount(6, $rest);
        $this->assertSame(8, $user->badges()->count());

        // Walau streak turun ke 0 (putus), seluruh 8 lencana tetap tersimpan permanen
        $awarder->awardForStreak($user, 0);
        $list = $awarder->listForUser($user);
        $this->assertCount(8, $list);
        $this->assertCount(8, array_filter($list, fn ($b) => $b['unlocked']));
    }
}
