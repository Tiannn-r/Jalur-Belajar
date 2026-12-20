<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\Stage;
use App\Models\StudySession;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use App\Services\ProgressCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgressAndCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_crud_tujuan_tahap_topik_sub_tugas_default_dan_hapus_dengan_konfirmasi_nama(): void
    {
        $user = User::factory()->create();

        // 1. Buat Tujuan
        $this->actingAs($user)->post('/goals', [
            'title' => 'Belajar MySQL',
            'priority' => 'tinggi',
            'status' => Goal::STATUS_AKTIF,
        ])->assertRedirect();

        $goal = Goal::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('Belajar MySQL', $goal->title);

        // 2. Tambah 2 Tahap & Reorder (arah up/down maupun array)
        $this->actingAs($user)->post("/goals/{$goal->id}/stages", ['title' => 'Tahap A'])->assertRedirect();
        $this->actingAs($user)->post("/goals/{$goal->id}/stages", ['title' => 'Tahap B'])->assertRedirect();

        $stages = $goal->stages()->get();
        $this->assertCount(2, $stages);

        $this->actingAs($user)->patch("/goals/{$goal->id}/stages/reorder", [
            'stage_id' => $stages[1]->id,
            'direction' => 'up',
        ])->assertRedirect();

        $this->assertSame(1, $stages[1]->fresh()->position);
        $this->assertSame(2, $stages[0]->fresh()->position);

        // 3. Tambah Topik -> otomatis mendapat 1 sub-tugas default bernama sama dengan topik
        $stage = $stages[0];
        $this->actingAs($user)->post("/stages/{$stage->id}/topics", [
            'title' => 'Index dan Query',
            'estimated_hours' => 4.5,
        ])->assertRedirect();

        $topic = Topic::where('stage_id', $stage->id)->firstOrFail();
        $this->assertCount(1, $topic->tasks);
        $this->assertSame('Index dan Query', $topic->tasks->first()->title);

        // 4. Tambah sub-tugas tambahan & ubah judul saat masih belum selesai
        $this->actingAs($user)->post("/topics/{$topic->id}/tasks", ['title' => 'Latihan EXPLAIN'])->assertRedirect();
        $addedTask = $topic->tasks()->where('title', 'Latihan EXPLAIN')->firstOrFail();

        $this->actingAs($user)->patch("/tasks/{$addedTask->id}", ['title' => 'Latihan EXPLAIN Analyze'])->assertRedirect();
        $this->assertSame('Latihan EXPLAIN Analyze', $addedTask->fresh()->title);

        // 5. Mulai sesi, tambah sumber belajar (URL buruk ditolak, https diterima) & catatan
        $this->actingAs($user)->postJson("/tasks/{$addedTask->id}/sessions/start")->assertOk();
        $session = StudySession::where('task_id', $addedTask->id)->firstOrFail();

        $this->actingAs($user)->postJson("/sessions/{$session->id}/resources", [
            'title' => 'URL Berbahaya',
            'type' => 'link',
            'url' => 'javascript:alert(1)',
        ])->assertStatus(422);

        $this->actingAs($user)->postJson("/sessions/{$session->id}/resources", [
            'title' => 'Docs MySQL',
            'type' => 'link',
            'url' => 'https://dev.mysql.com/doc/',
        ])->assertStatus(201);

        $this->actingAs($user)->postJson("/sessions/{$session->id}/notes", [
            'body' => 'Gunakan index komposit pada kolom filter utama.',
        ])->assertStatus(201);

        // 6. Hapus tujuan ditolak jika confirm_title salah, berhasil jika cocok persis
        $this->actingAs($user)->delete("/goals/{$goal->id}", ['confirm_title' => 'Salah'])
            ->assertSessionHasErrors('confirm_title');
        $this->assertNotSoftDeleted('goals', ['id' => $goal->id]);

        $this->actingAs($user)->delete("/goals/{$goal->id}", ['confirm_title' => 'Belajar MySQL'])
            ->assertRedirect(route('goals.index'));
        $this->assertSoftDeleted('goals', ['id' => $goal->id]);
    }

    public function test_perhitungan_progres_mengabaikan_topik_yang_dihapus(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->for($user)->create(['status' => Goal::STATUS_AKTIF]);
        $stage = Stage::factory()->for($goal)->create(['position' => 1]);

        Topic::factory()->for($stage)->create(['status' => Topic::STATUS_SELESAI, 'completed_at' => now()]);
        Topic::factory()->for($stage)->create(['status' => Topic::STATUS_SEDANG]);
        $deletedTopic = Topic::factory()->for($stage)->create(['status' => Topic::STATUS_BELUM_MULAI]);
        $deletedTopic->delete();

        $calculator = app(ProgressCalculator::class);
        $stats = $calculator->forGoal($goal);

        $this->assertSame(2, $stats['total']);
        $this->assertSame(1, $stats['completed']);
        $this->assertSame(50, $stats['percent']);
    }
}
