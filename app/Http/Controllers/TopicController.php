<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReorderTopicsRequest;
use App\Http\Requests\StoreTopicRequest;
use App\Http\Requests\UpdateTopicRequest;
use App\Http\Requests\UpdateTopicStatusRequest;
use App\Models\Stage;
use App\Models\Topic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TopicController extends Controller
{
    public function store(StoreTopicRequest $request, Stage $stage): RedirectResponse
    {
        $validated = $request->validated();
        $status = $validated['status'] ?? Topic::STATUS_BELUM_MULAI;
        $nextPosition = (int) $stage->topics()->max('position') + 1;

        $stage->topics()->create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'estimated_hours' => $validated['estimated_hours'] ?? null,
            'due_date' => $validated['due_date'] ?? null,
            'difficulty' => $validated['difficulty'] ?? null,
            'status' => $status,
            'position' => $nextPosition,
            'completed_at' => $status === Topic::STATUS_SELESAI ? now() : null,
        ]);

        return redirect()
            ->route('goals.show', $stage->goal_id)
            ->with('success', 'Topik baru berhasil ditambahkan.');
    }

    public function show(Topic $topic): View
    {
        Gate::authorize('view', $topic);

        $topic->load(['stage.goal', 'tasks', 'resources', 'notes' => fn ($q) => $q->latest('updated_at')]);

        $allTasksDone = $topic->tasks->isNotEmpty()
            && $topic->tasks->every(fn ($task) => $task->is_done);

        return view('topics.show', [
            'topic' => $topic,
            'allTasksDone' => $allTasksDone,
        ]);
    }

    public function update(UpdateTopicRequest $request, Topic $topic): RedirectResponse
    {
        $validated = $request->validated();
        $completedAt = $topic->completed_at;

        if ($validated['status'] === Topic::STATUS_SELESAI && $completedAt === null) {
            $completedAt = now();
        } elseif ($validated['status'] !== Topic::STATUS_SELESAI) {
            $completedAt = null;
        }

        $topic->update([
            ...$validated,
            'completed_at' => $completedAt,
        ]);

        return redirect()
            ->route('topics.show', $topic)
            ->with('success', 'Topik berhasil diperbarui.');
    }

    public function updateStatus(UpdateTopicStatusRequest $request, Topic $topic): RedirectResponse
    {
        $status = $request->validated('status');

        $topic->update([
            'status' => $status,
            'completed_at' => $status === Topic::STATUS_SELESAI ? ($topic->completed_at ?? now()) : null,
        ]);

        return back()->with('success', 'Status topik diperbarui.');
    }

    public function destroy(Topic $topic): RedirectResponse
    {
        Gate::authorize('delete', $topic);

        $goalId = $topic->stage->goal_id;
        $topic->delete();

        return redirect()
            ->route('goals.show', $goalId)
            ->with('success', 'Topik berhasil dihapus.');
    }

    public function reorder(ReorderTopicsRequest $request, Stage $stage): RedirectResponse
    {
        $topicIds = $request->validated('topic_ids');

        DB::transaction(function () use ($stage, $topicIds) {
            foreach ($topicIds as $index => $topicId) {
                $stage->topics()
                    ->where('id', $topicId)
                    ->update(['position' => $index + 1]);
            }
        });

        return back()->with('success', 'Urutan topik diperbarui.');
    }
}
