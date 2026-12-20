<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\ImportBatch;
use App\Models\Stage;
use App\Models\StudySession;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EndToEndIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_alur_lengkap_pengguna_v2_dari_tujuan_mode_fokus_streak_hingga_import(): void
    {
        $user = User::factory()->create();

        // 1. Pengguna baru melihat empty state di dashboard
        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Belum ada tujuan aktif');

        // 2. Buat tujuan belajar baru
        $this->actingAs($user)
            ->post('/goals', [
                'title' => 'Kuasai Laravel 13',
                'description' => 'Target v2 siap live.',
                'priority' => 'tinggi',
                'status' => Goal::STATUS_AKTIF,
            ])
            ->assertRedirect();

        $goal = Goal::where('user_id', $user->id)->firstOrFail();

        // 3. Tambah tahap & topik (otomatis buat 1 sub-tugas default)
        $this->actingAs($user)->post("/goals/{$goal->id}/stages", ['title' => 'Tahap 1: Inti'])->assertRedirect();
        $stage = Stage::where('goal_id', $goal->id)->firstOrFail();

        $this->actingAs($user)->post("/stages/{$stage->id}/topics", [
            'title' => 'Belajar Eloquent',
            'estimated_hours' => 5,
        ])->assertRedirect();

        $topic = Topic::where('stage_id', $stage->id)->firstOrFail();
        $defaultTask = $topic->tasks()->firstOrFail();

        // 4. Buka Mode Fokus -> tambah catatan -> Selesai -> simpan refleksi
        $this->actingAs($user)->get("/tasks/{$defaultTask->id}/focus")->assertOk();
        $session = StudySession::where('task_id', $defaultTask->id)->firstOrFail();

        $this->actingAs($user)->postJson("/sessions/{$session->id}/notes", [
            'body' => 'Eager loading mencegah N+1 query.',
        ])->assertStatus(201);

        $finish = $this->actingAs($user)->postJson("/sessions/{$session->id}/finish")->assertOk();
        $finish->assertJsonPath('streak_lit_now', true);
        $finish->assertJsonPath('streak.current', 1);

        $this->actingAs($user)->patchJson("/sessions/{$session->id}/reflection", [
            'reflection' => 'Paham hasMany dan eager loading.',
        ])->assertOk();

        // 5. Topik otomatis selesai -> progres 100%, refleksi muncul di Jurnal
        $this->assertSame(Topic::STATUS_SELESAI, $topic->fresh()->status);

        $this->actingAs($user)
            ->get('/journal?q=hasMany')
            ->assertOk()
            ->assertSee('Paham hasMany dan eager loading.');

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('100%');

        // 6. Import roadmap lewat teks tempel -> pratinjau -> simpan -> urungkan
        $this->actingAs($user)->post('/import/preview', [
            'source_type' => 'text',
            'text' => "# Belajar Docker\n## Dasar\n- Image dan Container (4 jam)\n  - Jalankan container pertama",
        ])->assertRedirect(route('import.preview'));

        $this->actingAs($user)
            ->get('/import/preview')
            ->assertOk()
            ->assertSee('Belajar Docker')
            ->assertSee('Image dan Container');

        $this->actingAs($user)->post('/import/commit', [
            'target_mode' => 'new',
            'goal_title' => 'Belajar Docker',
            'start_date' => '2026-12-20',
        ])->assertRedirect();

        $batch = ImportBatch::where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user)
            ->get("/goals/{$batch->goal_id}")
            ->assertOk()
            ->assertSee('Belajar Docker')
            ->assertSee('Urungkan');

        $this->actingAs($user)->post("/import/{$batch->id}/undo")->assertRedirect(route('goals.index'));
        $this->assertSoftDeleted('goals', ['id' => $batch->goal_id]);
    }
}
