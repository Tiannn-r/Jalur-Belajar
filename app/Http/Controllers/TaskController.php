<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReorderTasksRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use App\Models\Topic;
use App\Services\TopicTaskService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
    public function __construct(
        private readonly TopicTaskService $topicTaskService,
    ) {}

    public function store(StoreTaskRequest $request, Topic $topic): RedirectResponse
    {
        Gate::authorize('update', $topic);

        $nextPosition = (int) $topic->tasks()->max('position') + 1;

        Task::create([
            'topic_id' => $topic->id,
            'title' => $request->validated('title'),
            'status' => Task::STATUS_BELUM,
            'is_done' => false,
            'position' => $nextPosition,
        ]);

        // Jika sebelumnya topik sudah selesai lalu ditambah sub-tugas baru, sesuaikan status topik
        $this->topicTaskService->syncTopicCompletion($topic);

        return back()->with('success', 'Sub-tugas berhasil ditambahkan.');
    }

    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse
    {
        $response = Gate::inspect('update', $task);
        if ($response->denied()) {
            return back()->with('error', $response->message() ?: 'Sub-tugas terkunci tidak bisa diubah.');
        }

        $task->update([
            'title' => $request->validated('title'),
        ]);

        return back()->with('success', 'Judul sub-tugas berhasil diperbarui.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        abort_unless($task->topic?->stage?->goal?->user_id === auth()->id(), 403);

        $response = Gate::inspect('delete', $task);
        if ($response->denied()) {
            return back()->with('error', $response->message() ?: 'Sub-tugas terkunci tidak bisa dihapus.');
        }

        $topic = $task->topic;
        $task->delete();

        if ($topic) {
            // Pastikan topik tidak pernah kosong tanpa sub-tugas
            $this->topicTaskService->ensureDefaultTask($topic);
            $this->topicTaskService->syncTopicCompletion($topic);
        }

        return back()->with('success', 'Sub-tugas berhasil dihapus.');
    }

    public function reorder(ReorderTasksRequest $request, Topic $topic): RedirectResponse
    {
        Gate::authorize('update', $topic);

        $task = Task::findOrFail((int) $request->validated('task_id'));
        $response = Gate::inspect('reorder', $task);
        if ($response->denied()) {
            return back()->with('error', $response->message() ?: 'Sub-tugas terkunci tidak bisa dipindahkan.');
        }

        try {
            $this->topicTaskService->reorderTask($topic, $task, (string) $request->validated('direction'));
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Urutan sub-tugas berhasil diperbarui.');
    }
}
