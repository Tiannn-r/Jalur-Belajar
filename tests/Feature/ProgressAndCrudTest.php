<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\Note;
use App\Models\Resource;
use App\Models\Stage;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use App\Services\ProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgressAndCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_crud_tujuan_tahap_topik_tugas_sumber_dan_catatan_berjalan_benar(): void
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

        // 2. Tambah 2 Tahap & Reorder
        $this->actingAs($user)->post("/goals/{$goal->id}/stages", ['title' => 'Tahap A'])->assertRedirect();
        $this->actingAs($user)->post("/goals/{$goal->id}/stages", ['title' => 'Tahap B'])->assertRedirect();

        $stages = $goal->stages()->get();
        $this->assertCount(2, $stages);

        $this->actingAs($user)->patch("/goals/{$goal->id}/stages/reorder", [
            'stage_ids' => [$stages[1]->id, $stages[0]->id],
        ])->assertRedirect();

        $this->assertSame(1, $stages[1]->fresh()->position);
        $this->assertSame(2, $stages[0]->fresh()->position);

        // 3. Tambah Topik & Ubah Status ke Selesai (completed_at terisi otomatis)
        $stage = $stages[0];
        $this->actingAs($user)->post("/stages/{$stage->id}/topics", [
            'title' => 'Index dan Query',
            'estimated_hours' => 4.5,
        ])->assertRedirect();

        $topic = Topic::where('stage_id', $stage->id)->firstOrFail();
        $this->assertNull($topic->completed_at);

        $this->actingAs($user)->patch("/topics/{$topic->id}/status", [
            'status' => Topic::STATUS_SELESAI,
        ])->assertRedirect();

        $this->assertSame(Topic::STATUS_SELESAI, $topic->fresh()->status);
        $this->assertNotNull($topic->fresh()->completed_at);

        // 4. Tambah & Centang Sub-tugas
        $this->actingAs($user)->post("/topics/{$topic->id}/tasks", ['title' => 'Latihan EXPLAIN'])->assertRedirect();
        $task = Task::where('topic_id', $topic->id)->firstOrFail();

        $this->actingAs($user)->patch("/tasks/{$task->id}", ['is_done' => true])->assertRedirect();
        $this->assertTrue($task->fresh()->is_done);

        // 5. Sumber Belajar: URL valid diterima, URL berbahaya ditolak
        $this->actingAs($user)->post("/topics/{$topic->id}/resources", [
            'title' => 'URL Berbahaya',
            'type' => 'link',
            'url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('url');

        $this->actingAs($user)->post("/topics/{$topic->id}/resources", [
            'title' => 'Docs MySQL',
            'type' => 'link',
            'url' => 'https://dev.mysql.com/doc/',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('resources', [
            'topic_id' => $topic->id,
            'title' => 'Docs MySQL',
        ]);

        // 6. Catatan
        $this->actingAs($user)->post("/topics/{$topic->id}/notes", [
            'body' => 'Gunakan index komposit pada kolom filter utama.',
        ])->assertRedirect();

        $this->assertDatabaseHas('notes', [
            'topic_id' => $topic->id,
            'body' => 'Gunakan index komposit pada kolom filter utama.',
        ]);

        // 7. Soft delete tujuan
        $this->actingAs($user)->delete("/goals/{$goal->id}")->assertRedirect();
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

        $service = app(ProgressService::class);
        $stats = $service->goalStats($goal);

        // 1 selesai dari 2 topik aktif = 50% (topik soft-deleted tidak dihitung)
        $this->assertSame(2, $stats['total']);
        $this->assertSame(1, $stats['completed']);
        $this->assertSame(50, $stats['percent']);

        $dashboard = $service->getDashboardData($user);
        $this->assertSame(1, $dashboard['summary']['active_goals_count']);
        $this->assertSame(50, $dashboard['summary']['average_progress']);
        $this->assertNotNull($dashboard['nextTopic']);
    }
}
