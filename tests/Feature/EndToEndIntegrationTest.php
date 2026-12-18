<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\ImportBatch;
use App\Models\Stage;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EndToEndIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_alur_lengkap_pengguna_dari_tujuan_hingga_progres_dan_import(): void
    {
        $user = User::factory()->create();

        // 1. Pengguna baru melihat empty state di dashboard
        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Belum ada tujuan belajar');

        // 2. Buat tujuan belajar baru
        $this->actingAs($user)
            ->post('/goals', [
                'title' => 'Kuasai Laravel 13',
                'description' => 'Target MVP siap live.',
                'priority' => 'tinggi',
                'status' => Goal::STATUS_AKTIF,
            ])
            ->assertRedirect();

        $goal = Goal::where('user_id', $user->id)->firstOrFail();

        // 3. Tambah tahap & topik
        $this->actingAs($user)->post("/goals/{$goal->id}/stages", ['title' => 'Tahap 1: Inti'])->assertRedirect();
        $stage = Stage::where('goal_id', $goal->id)->firstOrFail();

        $this->actingAs($user)->post("/stages/{$stage->id}/topics", [
            'title' => 'Belajar Eloquent',
            'estimated_hours' => 5,
            'status' => Topic::STATUS_SEDANG,
        ])->assertRedirect();

        $topic = Topic::where('stage_id', $stage->id)->firstOrFail();

        // 4. Tambah sub-tugas dan centang selesai -> banner saran tandai topik selesai muncul
        $this->actingAs($user)->post("/topics/{$topic->id}/tasks", ['title' => 'Pahami relasi hasMany'])->assertRedirect();
        $task = Task::where('topic_id', $topic->id)->firstOrFail();

        $this->actingAs($user)->patch("/tasks/{$task->id}", ['is_done' => true])->assertRedirect();

        $this->actingAs($user)
            ->get("/topics/{$topic->id}")
            ->assertOk()
            ->assertSee('Semua sub-tugas selesai. Tandai topik selesai?');

        // 5. Tandai topik selesai + tambah sumber belajar & catatan
        $this->actingAs($user)->patch("/topics/{$topic->id}/status", ['status' => Topic::STATUS_SELESAI])->assertRedirect();

        $this->actingAs($user)->post("/topics/{$topic->id}/resources", [
            'title' => 'Laravel Docs',
            'type' => 'link',
            'url' => 'https://laravel.com/docs',
        ])->assertSessionHasNoErrors();

        $this->actingAs($user)->post("/topics/{$topic->id}/notes", [
            'body' => 'Eager loading mencegah N+1 query.',
        ])->assertRedirect();

        // 6. Cek /notes dengan pencarian
        $this->actingAs($user)
            ->get('/notes?q=Eager')
            ->assertOk()
            ->assertSee('Eager loading mencegah N+1 query.');

        // 7. Cek /dashboard dan /goals/{goal} menampilkan progres 100% dan saran tandai tujuan selesai
        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('100%');

        $this->actingAs($user)
            ->get("/goals/{$goal->id}")
            ->assertOk()
            ->assertSee('Semua topik selesai. Tandai tujuan selesai?');

        // 8. Import roadmap lewat teks tempel -> pratinjau -> simpan -> urungkan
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
            'start_date' => '2026-12-18',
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
