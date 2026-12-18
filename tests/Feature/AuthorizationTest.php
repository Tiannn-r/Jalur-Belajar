<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\ImportBatch;
use App\Models\Note;
use App\Models\Resource;
use App\Models\Stage;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengguna_tidak_boleh_mengubah_atau_menghapus_data_pengguna_lain(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $goal = Goal::factory()->for($owner)->create();
        $stage = Stage::factory()->for($goal)->create();
        $topic = Topic::factory()->for($stage)->create();
        $task = Task::factory()->for($topic)->create();
        $resource = Resource::factory()->for($topic)->create();
        $note = Note::factory()->for($topic)->create();
        $batch = ImportBatch::factory()->for($owner)->for($goal)->create();

        // Goal milik orang lain
        $this->actingAs($otherUser)->patch("/goals/{$goal->id}", [
            'title' => 'Disabotase',
            'status' => Goal::STATUS_AKTIF,
        ])->assertForbidden();
        $this->actingAs($otherUser)->patch("/goals/{$goal->id}/status", [
            'status' => Goal::STATUS_SELESAI,
        ])->assertForbidden();
        $this->actingAs($otherUser)->delete("/goals/{$goal->id}")->assertForbidden();

        // Stage milik orang lain
        $this->actingAs($otherUser)->post("/goals/{$goal->id}/stages", ['title' => 'Tahap Ilegal'])->assertForbidden();
        $this->actingAs($otherUser)->patch("/stages/{$stage->id}", ['title' => 'Ubah Ilegal'])->assertForbidden();
        $this->actingAs($otherUser)->delete("/stages/{$stage->id}")->assertForbidden();

        // Topic milik orang lain
        $this->actingAs($otherUser)->post("/stages/{$stage->id}/topics", ['title' => 'Topik Ilegal'])->assertForbidden();
        $this->actingAs($otherUser)->patch("/topics/{$topic->id}/status", ['status' => Topic::STATUS_SELESAI])->assertForbidden();
        $this->actingAs($otherUser)->delete("/topics/{$topic->id}")->assertForbidden();

        // Task, Resource, Note milik orang lain
        $this->actingAs($otherUser)->post("/topics/{$topic->id}/tasks", ['title' => 'Tugas Ilegal'])->assertForbidden();
        $this->actingAs($otherUser)->patch("/tasks/{$task->id}", ['is_done' => true])->assertForbidden();
        $this->actingAs($otherUser)->delete("/tasks/{$task->id}")->assertForbidden();

        $this->actingAs($otherUser)->post("/topics/{$topic->id}/resources", [
            'title' => 'Link Ilegal',
            'type' => 'link',
            'url' => 'https://example.com',
        ])->assertForbidden();
        $this->actingAs($otherUser)->patch("/resources/{$resource->id}", ['is_done' => true])->assertForbidden();
        $this->actingAs($otherUser)->delete("/resources/{$resource->id}")->assertForbidden();

        $this->actingAs($otherUser)->post("/topics/{$topic->id}/notes", ['body' => 'Catatan Ilegal'])->assertForbidden();
        $this->actingAs($otherUser)->patch("/notes/{$note->id}", ['body' => 'Ubah Ilegal'])->assertForbidden();
        $this->actingAs($otherUser)->delete("/notes/{$note->id}")->assertForbidden();

        // Import batch milik orang lain
        $this->actingAs($otherUser)->post("/import/{$batch->id}/undo")->assertForbidden();
    }
}
