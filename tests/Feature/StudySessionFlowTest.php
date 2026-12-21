<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\Note;
use App\Models\Resource;
use App\Models\Stage;
use App\Models\StudySession;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use App\Services\StreakQueryService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudySessionFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_siklus_sesi_durasi_server_istirahat_keluar_tanpa_simpan_autopause_dan_konflik(): void
    {
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $goal = Goal::factory()->for($user)->create();
        $stage = Stage::factory()->for($goal)->create();
        $topic = Topic::factory()->for($stage)->create(['status' => Topic::STATUS_BELUM_MULAI]);
        $task1 = Task::factory()->for($topic)->create(['status' => Task::STATUS_BELUM, 'position' => 1]);
        $task2 = Task::factory()->for($topic)->create(['status' => Task::STATUS_BELUM, 'position' => 2]);

        Carbon::setTestNow(Carbon::create(2026, 12, 20, 19, 0, 0, 'Asia/Jakarta'));

        // 1. Mulai sesi 1 -> tolak mulai sesi 2 (HTTP 409)
        $startRes = $this->actingAs($user)->postJson("/tasks/{$task1->id}/sessions/start")->assertOk();
        $s1Id = $startRes->json('session_id');
        $this->actingAs($user)->postJson("/tasks/{$task2->id}/sessions/start")->assertStatus(409);

        // 2. Fokus 10 menit -> Istirahat 5 menit -> Lanjut -> Fokus 5 menit -> total belajar = 15 menit (900 detik)
        Carbon::setTestNow(now()->addMinutes(10));
        $this->actingAs($user)->postJson("/sessions/{$s1Id}/break")->assertOk();

        Carbon::setTestNow(now()->addMinutes(5));
        $this->actingAs($user)->postJson("/sessions/{$s1Id}/resume")->assertOk();

        Carbon::setTestNow(now()->addMinutes(5));
        $hb = $this->actingAs($user)->postJson("/sessions/{$s1Id}/heartbeat")->assertOk();
        $this->assertSame(900, $hb->json('computed_active_seconds'));

        // 3. Simpan dan keluar -> sesi paused, task dijeda, waktu tercatat tetapi streak BELUM menyala
        $this->actingAs($user)->postJson("/sessions/{$s1Id}/save-exit")->assertOk();
        $s1 = StudySession::findOrFail($s1Id);
        $this->assertSame(StudySession::STATUS_PAUSED, $s1->status);
        $this->assertSame(900, $s1->active_seconds);
        $this->assertSame(300, $s1->paused_seconds);
        $this->assertSame(Task::STATUS_DIJEDA, $task1->fresh()->status);

        $streakMid = app(StreakQueryService::class)->forUser($user);
        $this->assertFalse($streakMid['is_lit_today']);
        $this->assertSame(0, $streakMid['current']);

        // 4. Lanjutkan -> tambah catatan & sumber -> Keluar tanpa menyimpan -> kembali ke status dijeda & hapus catatan baru
        $s2Id = $this->actingAs($user)->postJson("/tasks/{$task1->id}/sessions/start")->assertOk()->json('session_id');
        $noteId = $this->actingAs($user)->postJson("/sessions/{$s2Id}/notes", ['body' => 'Catatan buang'])->assertStatus(201)->json('id');
        $resId = $this->actingAs($user)->postJson("/sessions/{$s2Id}/resources", ['title' => 'Link buang', 'type' => 'link', 'url' => 'https://example.com'])->assertStatus(201)->json('id');

        $this->actingAs($user)->postJson("/sessions/{$s2Id}/discard-exit")->assertOk();
        $this->assertDatabaseMissing('notes', ['id' => $noteId]);
        $this->assertDatabaseMissing('resources', ['id' => $resId]);
        $this->assertSame(Task::STATUS_DIJEDA, $task1->fresh()->status);

        // 5. Uji keluar tanpa menyimpan dari status BELUM (task2) -> kembali ke BELUM
        $s3Id = $this->actingAs($user)->postJson("/tasks/{$task2->id}/sessions/start")->assertOk()->json('session_id');
        $this->actingAs($user)->postJson("/sessions/{$s3Id}/discard-exit")->assertOk();
        $this->assertSame(Task::STATUS_BELUM, $task2->fresh()->status);

        // 6. Uji autopause > 2 menit tanpa heartbeat
        $s4Id = $this->actingAs($user)->postJson("/tasks/{$task2->id}/sessions/start")->assertOk()->json('session_id');
        Carbon::setTestNow(now()->addMinutes(4));
        $this->actingAs($user)->postJson("/sessions/{$s4Id}/heartbeat")->assertOk();
        $lastHb = now()->copy();

        // Hentikan heartbeat selama 3 menit -> jalankan sessions:autopause
        Carbon::setTestNow(now()->addMinutes(3));
        $this->artisan('sessions:autopause')->assertExitCode(0);

        $s4 = StudySession::findOrFail($s4Id);
        $this->assertSame(StudySession::STATUS_PAUSED, $s4->status);
        $this->assertTrue($s4->is_auto_paused);
        $this->assertSame(240, $s4->active_seconds); // disimpan sampai heartbeat terakhir (4 menit = 240 dtk)
        $this->assertSame($lastHb->toDateTimeString(), $s4->ended_at->toDateTimeString());
        $this->assertSame(Task::STATUS_DIJEDA, $task2->fresh()->status);

        // 7. Buang progres pada task2 yang dijeda otomatis -> kembali ke belum
        $this->actingAs($user)->postJson("/tasks/{$task2->id}/discard-progress")->assertOk();
        $this->assertSame(Task::STATUS_BELUM, $task2->fresh()->status);

        // 8. Selesaikan task1 & task2 -> streak menyala dan topik otomatis selesai
        $s5Id = $this->actingAs($user)->postJson("/tasks/{$task1->id}/sessions/start")->assertOk()->json('session_id');
        Carbon::setTestNow(now()->addMinutes(10));
        $fin1 = $this->actingAs($user)->postJson("/sessions/{$s5Id}/finish")->assertOk();
        $fin1->assertJsonPath('streak_lit_now', true);
        $fin1->assertJsonPath('streak.current', 1);
        $this->assertTrue($task1->fresh()->isLocked());

        $s6Id = $this->actingAs($user)->postJson("/tasks/{$task2->id}/sessions/start")->assertOk()->json('session_id');
        $fin2 = $this->actingAs($user)->postJson("/sessions/{$s6Id}/finish")->assertOk();
        $fin2->assertJsonPath('streak_lit_now', false); // sudah menyala sebelumnya hari ini
        $this->assertSame(Topic::STATUS_SELESAI, $topic->fresh()->status);
    }

    public function test_started_at_tetap_utuh_dan_lazy_autopause_bekerja_tanpa_cron(): void
    {
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $goal = Goal::factory()->for($user)->create();
        $stage = Stage::factory()->for($goal)->create();
        $topic = Topic::factory()->for($stage)->create(['status' => Topic::STATUS_BELUM_MULAI]);
        $task = Task::factory()->for($topic)->create(['status' => Task::STATUS_BELUM, 'position' => 1]);

        $t0 = Carbon::create(2026, 12, 21, 10, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($t0);

        $s1Id = $this->actingAs($user)->postJson("/tasks/{$task->id}/sessions/start")->assertOk()->json('session_id');
        $initialStartedAt = StudySession::findOrFail($s1Id)->started_at->toDateTimeString();

        // Setelah 1 menit -> Istirahat -> tunggu 20 detik -> heartbeat harus mempertahankan started_at & menghitung istirahat berjalan
        Carbon::setTestNow($t0->copy()->addSeconds(60));
        $this->actingAs($user)->postJson("/sessions/{$s1Id}/break")->assertOk();

        Carbon::setTestNow($t0->copy()->addSeconds(80));
        $hb = $this->actingAs($user)->postJson("/sessions/{$s1Id}/heartbeat")->assertOk();
        $this->assertSame(60, $hb->json('computed_active_seconds'));
        $this->assertSame(20, $hb->json('paused_seconds'));
        $this->assertSame($initialStartedAt, StudySession::findOrFail($s1Id)->started_at->toDateTimeString());

        // Simulasikan tab ditutup 15 jam tanpa cron sessions:autopause -> buka Mode Fokus lagi harus lazy auto-pause sesi lama & buat sesi baru 0 detik
        Carbon::setTestNow($t0->copy()->addHours(15));
        $s2Res = $this->actingAs($user)->postJson("/tasks/{$task->id}/sessions/start")->assertOk();
        $s2Id = $s2Res->json('session_id');

        $this->assertNotSame($s1Id, $s2Id);
        $this->assertSame(0, $s2Res->json('computed_active_seconds'));

        $oldSession = StudySession::findOrFail($s1Id);
        $this->assertSame(StudySession::STATUS_PAUSED, $oldSession->status);
        $this->assertTrue($oldSession->is_auto_paused);
        $this->assertSame(60, $oldSession->active_seconds);
        $this->assertSame(20, $oldSession->paused_seconds);
    }
}
