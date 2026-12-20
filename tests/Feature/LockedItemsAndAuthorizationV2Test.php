<?php

namespace Tests\Feature;

use App\Models\Flashcard;
use App\Models\Goal;
use App\Models\Note;
use App\Models\PushSubscription;
use App\Models\Resource;
use App\Models\RestDay;
use App\Models\Stage;
use App\Models\StudySession;
use App\Models\Target;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LockedItemsAndAuthorizationV2Test extends TestCase
{
    use RefreshDatabase;

    public function test_pengguna_tidak_bisa_mengakses_data_pengguna_lain(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $goal = Goal::factory()->for($owner)->create();
        $stage = Stage::factory()->for($goal)->create();
        $topic = Topic::factory()->for($stage)->create();
        $task = Task::factory()->for($topic)->create(['status' => Task::STATUS_BELUM]);
        $session = StudySession::factory()->create([
            'user_id' => $owner->id,
            'goal_id' => $goal->id,
            'topic_id' => $topic->id,
            'task_id' => $task->id,
            'status' => StudySession::STATUS_RUNNING,
        ]);
        $resource = Resource::factory()->for($topic)->create(['task_id' => $task->id]);
        $note = Note::factory()->for($topic)->create(['task_id' => $task->id]);
        $target = Target::factory()->for($owner)->create();
        $card = Flashcard::factory()->for($owner)->create();
        $restDay = RestDay::factory()->for($owner)->create(['rest_date' => now('Asia/Jakarta')->addDay()->toDateString()]);
        $sub = PushSubscription::factory()->for($owner)->create();

        $this->actingAs($intruder)->get("/goals/{$goal->id}")->assertForbidden();
        $this->actingAs($intruder)->delete("/goals/{$goal->id}", ['confirm_title' => $goal->title])->assertForbidden();
        $this->actingAs($intruder)->get("/topics/{$topic->id}")->assertForbidden();
        $this->actingAs($intruder)->get("/tasks/{$task->id}/history")->assertForbidden();
        $this->actingAs($intruder)->postJson("/tasks/{$task->id}/sessions/start")->assertForbidden();
        $this->actingAs($intruder)->postJson("/sessions/{$session->id}/heartbeat")->assertForbidden();
        $this->actingAs($intruder)->postJson("/sessions/{$session->id}/finish")->assertForbidden();
        $this->actingAs($intruder)->deleteJson("/resources/{$resource->id}")->assertForbidden();
        $this->actingAs($intruder)->deleteJson("/notes/{$note->id}")->assertForbidden();
        $this->actingAs($intruder)->delete("/targets/{$target->id}")->assertForbidden();
        $this->actingAs($intruder)->postJson("/reviews/{$card->id}/rate", ['rating' => 'baik'])->assertForbidden();
        $this->actingAs($intruder)->delete("/rest-days/{$restDay->id}")->assertForbidden();

        // Hapus subscription milik intruder tidak boleh menghapus subscription milik owner
        $this->actingAs($intruder)->deleteJson('/push/subscriptions', ['endpoint' => $sub->endpoint])->assertOk();
        $this->assertDatabaseHas('push_subscriptions', ['id' => $sub->id]);

        // Jurnal intruder tidak menampilkan sesi selesai milik owner
        $session->update(['status' => StudySession::STATUS_COMPLETED, 'reflection' => 'Rahasia Pemilik']);
        $this->actingAs($intruder)->get('/journal')->assertOk()->assertDontSee('Rahasia Pemilik');
    }

    public function test_item_terkunci_tidak_bisa_diubah_dihapus_atau_dipindah_kecuali_hapus_tujuan_dengan_konfirmasi(): void
    {
        $user = User::factory()->create();
        $goal = Goal::factory()->for($user)->create(['title' => 'Tujuan Rahasia']);
        $stage = Stage::factory()->for($goal)->create(['position' => 1]);
        $topic = Topic::factory()->for($stage)->create(['position' => 1]);
        $lockedTask = Task::factory()->for($topic)->create([
            'title' => 'Sub-tugas Selesai',
            'status' => Task::STATUS_SELESAI,
            'is_done' => true,
            'position' => 1,
            'completed_at' => now(),
        ]);
        $openTask = Task::factory()->for($topic)->create([
            'title' => 'Sub-tugas Terbuka',
            'status' => Task::STATUS_BELUM,
            'is_done' => false,
            'position' => 2,
        ]);
        $lockedNote = Note::factory()->for($topic)->create(['task_id' => $lockedTask->id]);
        $lockedRes = Resource::factory()->for($topic)->create(['task_id' => $lockedTask->id]);

        // Sub-tugas selesai tidak bisa diubah, dihapus, dipindah, atau dibuka fokus
        $this->actingAs($user)->patch("/tasks/{$lockedTask->id}", ['title' => 'Ubah Judul'])->assertForbidden();
        $this->actingAs($user)->delete("/tasks/{$lockedTask->id}")->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseHas('tasks', ['id' => $lockedTask->id, 'title' => 'Sub-tugas Selesai']);

        $this->actingAs($user)->patch("/topics/{$topic->id}/tasks/reorder", [
            'task_id' => $lockedTask->id,
            'direction' => 'down',
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertSame(1, $lockedTask->fresh()->position);

        $this->actingAs($user)->postJson("/tasks/{$lockedTask->id}/sessions/start")->assertForbidden();

        // Catatan & sumber di sub-tugas terkunci tidak bisa dihapus
        $this->actingAs($user)->deleteJson("/notes/{$lockedNote->id}")->assertForbidden();
        $this->actingAs($user)->deleteJson("/resources/{$lockedRes->id}")->assertForbidden();

        // Topik & tahap berisi item terkunci tidak bisa dihapus
        $this->actingAs($user)->delete("/topics/{$topic->id}")->assertRedirect()->assertSessionHas('error');
        $this->assertNotSoftDeleted('topics', ['id' => $topic->id]);

        $this->actingAs($user)->delete("/stages/{$stage->id}")->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseHas('stages', ['id' => $stage->id]);

        // Hapus tujuan memerlukan ketik nama persis
        $this->actingAs($user)->delete("/goals/{$goal->id}", ['confirm_title' => 'Salah Nama'])
            ->assertSessionHasErrors('confirm_title');
        $this->assertNotSoftDeleted('goals', ['id' => $goal->id]);

        $this->actingAs($user)->delete("/goals/{$goal->id}", ['confirm_title' => 'Tujuan Rahasia'])
            ->assertRedirect(route('goals.index'));
        $this->assertSoftDeleted('goals', ['id' => $goal->id]);
    }
}
