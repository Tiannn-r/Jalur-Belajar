<?php

namespace Tests\Unit;

use App\Services\StreakCalculator;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class StreakCalculatorTest extends TestCase
{
    private StreakCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new StreakCalculator();
    }

    public function test_hari_berurutan_menghitung_streak_dan_rekor_dengan_benar(): void
    {
        $res = $this->calculator->calculate(
            ['2026-12-18', '2026-12-19', '2026-12-20'],
            [],
            '2026-12-20'
        );

        $this->assertSame(3, $res['current']);
        $this->assertSame(3, $res['longest']);
        $this->assertTrue($res['is_lit_today']);
        $this->assertSame(StreakCalculator::STATUS_MENYALA, $res['status']);
    }

    public function test_hari_terlewat_memutus_streak_tepat_pada_pergantian_hari_berikutnya(): void
    {
        // Tanggal 13 menyala, tanggal 14 kosong -> pada tanggal 15 (00:00) streak putus
        $res = $this->calculator->calculate(
            ['2026-12-11', '2026-12-12', '2026-12-13'],
            [],
            '2026-12-15'
        );

        $this->assertSame(0, $res['current']);
        $this->assertSame(3, $res['longest']);
        $this->assertFalse($res['is_lit_today']);
        $this->assertSame(StreakCalculator::STATUS_PUTUS, $res['status']);
    }

    public function test_hari_ini_belum_menyala_tetapi_kemarin_menyala_tetap_tampil_streak(): void
    {
        $res = $this->calculator->calculate(
            ['2026-12-18', '2026-12-19'],
            [],
            '2026-12-20'
        );

        $this->assertSame(2, $res['current']);
        $this->assertSame(2, $res['longest']);
        $this->assertFalse($res['is_lit_today']);
        $this->assertSame(StreakCalculator::STATUS_BELUM_MENYALA, $res['status']);
    }

    public function test_hari_istirahat_tidak_memutus_dan_tidak_menambah_streak(): void
    {
        // 13 menyala, 14 istirahat, 15 menyala -> total streak 2 (bukan 3)
        $res = $this->calculator->calculate(
            ['2026-12-13', '2026-12-15'],
            ['2026-12-14'],
            '2026-12-15'
        );

        $this->assertSame(2, $res['current']);
        $this->assertSame(2, $res['longest']);
        $this->assertTrue($res['is_lit_today']);
        $this->assertSame(StreakCalculator::STATUS_MENYALA, $res['status']);

        // Jika hari ini adalah hari istirahat
        $restToday = $this->calculator->calculate(
            ['2026-12-13', '2026-12-14'],
            ['2026-12-15'],
            '2026-12-15'
        );
        $this->assertSame(2, $restToday['current']);
        $this->assertTrue($restToday['is_rest_day_today']);
        $this->assertSame(StreakCalculator::STATUS_ISTIRAHAT, $restToday['status']);
    }

    public function test_pergantian_hari_tepat_2359_ke_0000_asia_jakarta(): void
    {
        // 23:59 tanggal 14 Des: kemarin (13 Des) menyala -> streak masih hidup (menunggu)
        $beforeMidnight = Carbon::create(2026, 12, 14, 23, 59, 0, 'Asia/Jakarta')->toDateString();
        $resBefore = $this->calculator->calculate(['2026-12-13'], [], $beforeMidnight);
        $this->assertSame(1, $resBefore['current']);
        $this->assertSame(StreakCalculator::STATUS_BELUM_MENYALA, $resBefore['status']);

        // 00:00 tanggal 15 Des: tanggal 14 penuh terlewat -> streak langsung putus
        $atMidnight = Carbon::create(2026, 12, 15, 0, 0, 0, 'Asia/Jakarta')->toDateString();
        $resAfter = $this->calculator->calculate(['2026-12-13'], [], $atMidnight);
        $this->assertSame(0, $resAfter['current']);
        $this->assertSame(1, $resAfter['longest']);
        $this->assertSame(StreakCalculator::STATUS_PUTUS, $resAfter['status']);
    }
}
