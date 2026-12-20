<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\RestDay;
use App\Models\Stage;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use App\Services\RestDayService;
use App\Services\StudySessionService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestDayServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_kuota_maks_2_per_minggu_tolak_hari_lewat_batal_dan_kuota_kembali_saat_selesai(): void
    {
        // Set hari Rabu, 16 Des 2026 (minggu 14 Des Senin – 20 Des Minggu)
        Carbon::setTestNow(Carbon::create(2026, 12, 16, 10, 0, 0, 'Asia/Jakarta'));

        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $restService = app(RestDayService::class);

        // 1. Tolak tanggal yang sudah lewat (15 Des)
        $rejectedPast = false;
        try {
            $restService->schedule($user, '2026-12-15');
        } catch (DomainException) {
            $rejectedPast = true;
        }
        $this->assertTrue($rejectedPast);

        // 2. Jadwalkan 2 hari istirahat di minggu ini (16 Des dan 18 Des)
        $r1 = $restService->schedule($user, '2026-12-16');
        $r2 = $restService->schedule($user, '2026-12-18');
        $this->assertSame(0, $restService->summaryForUser($user)['remaining_this_week']);

        // 3. Hari ke-3 pada minggu yang sama (19 Des) harus ditolak
        $rejectedQuota = false;
        try {
            $restService->schedule($user, '2026-12-19');
        } catch (DomainException) {
            $rejectedQuota = true;
        }
        $this->assertTrue($rejectedQuota);

        // 4. Batalkan r2 -> kuota kembali menjadi 1
        $restService->cancel($user, $r2);
        $this->assertSame(RestDay::STATUS_CANCELLED, $r2->fresh()->status);
        $this->assertSame(1, $restService->summaryForUser($user)['remaining_this_week']);

        // 5. Pengguna tetap menyelesaikan sub-tugas pada hari istirahat r1 (16 Des) -> dikonversi ke lit & kuota kembali 2
        $goal = Goal::factory()->for($user)->create();
        $stage = Stage::factory()->for($goal)->create();
        $topic = Topic::factory()->for($stage)->create();
        $task = Task::factory()->for($topic)->create(['status' => Task::STATUS_BELUM]);

        $sessionService = app(StudySessionService::class);
        $session = $sessionService->start($user, $task);
        $sessionService->finish($session);

        $this->assertSame(RestDay::STATUS_CONVERTED_TO_LIT, $r1->fresh()->status);
        $this->assertSame(2, $restService->summaryForUser($user)['remaining_this_week']);
    }
}
