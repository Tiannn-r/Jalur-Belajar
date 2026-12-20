<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReorderTopicsRequest;
use App\Http\Requests\StoreTopicRequest;
use App\Http\Requests\UpdateTopicRequest;
use App\Models\Stage;
use App\Models\StudySession;
use App\Models\Task;
use App\Models\Topic;
use App\Services\StudySessionService;
use App\Services\TopicTaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TopicController extends Controller
{
    public function __construct(
        private readonly TopicTaskService $topicTaskService,
        private readonly StudySessionService $sessionService,
    ) {}

    public function store(StoreTopicRequest $request, Stage $stage): RedirectResponse
    {
        Gate::authorize('update', $stage);

        DB::transaction(function () use ($request, $stage): void {
            $nextPosition = (int) $stage->topics()->max('position') + 1;

            $topic = Topic::create([
                ...$request->validated(),
                'stage_id' => $stage->id,
                'status' => Topic::STATUS_BELUM_MULAI,
                'position' => $nextPosition,
            ]);

            // Aturan A1: topik baru otomatis dibuatkan 1 sub-tugas default bernama sama dengan topik
            $this->topicTaskService->ensureDefaultTask($topic);
        });

        return back()->with('success', 'Topik dan sub-tugas default berhasil ditambahkan.');
    }

    /**
     * Halaman Detail Topik: hanya menampilkan daftar sub-tugas topik ini sesuai kontrak PLAN.md 3.3.
     */
    public function show(Request $request, Topic $topic): View
    {
        Gate::authorize('view', $topic);

        $user = $request->user();
        $tz = $user->effectiveTimezone();

        // Pastikan topik lama yang belum punya sub-tugas tetap memiliki sub-tugas default
        $this->topicTaskService->ensureDefaultTask($topic);

        $topic->load([
            'stage:id,goal_id,title',
            'stage.goal:id,user_id,title',
            'tasks' => fn ($q) => $q->orderBy('position')->orderBy('id')->with([
                'studySessions' => fn ($sq) => $sq
                    ->whereIn('status', [StudySession::STATUS_PAUSED, StudySession::STATUS_COMPLETED])
                    ->orderBy('started_at'),
            ])->withCount(['notes', 'resources']),
        ]);

        $activeSession = $this->sessionService->findActiveSession($user);

        $tasksData = $topic->tasks->map(function (Task $task) use ($tz): array {
            $isLocked = $task->isLocked();
            $base = [
                'id' => $task->id,
                'title' => $task->title,
                'status' => $isLocked ? Task::STATUS_SELESAI : ($task->status ?: Task::STATUS_BELUM),
                'is_locked' => $isLocked,
                'position' => $task->position,
            ];

            if ($isLocked) {
                $sessions = $task->studySessions;
                $firstSession = $sessions->first();
                $lastCompleted = $sessions->where('status', StudySession::STATUS_COMPLETED)->last();

                $base['summary'] = [
                    'total_active_seconds' => (int) $sessions->sum('active_seconds'),
                    'sessions_count' => $sessions->count(),
                    'first_started_at' => $firstSession?->started_at?->timezone($tz)->translatedFormat('d M Y'),
                    'completed_at' => ($task->completed_at ?? $lastCompleted?->ended_at)?->timezone($tz)->translatedFormat('d M Y'),
                    'notes_count' => (int) $task->notes_count,
                    'resources_count' => (int) $task->resources_count,
                    'reflection' => $lastCompleted?->reflection,
                ];
            } elseif ($base['status'] === Task::STATUS_DIJEDA) {
                $pausedSessions = $task->studySessions->where('status', StudySession::STATUS_PAUSED);
                $latestPaused = $pausedSessions->last();

                $base['saved_active_seconds'] = (int) $pausedSessions->sum('active_seconds');
                $base['is_auto_paused'] = (bool) ($latestPaused?->is_auto_paused ?? false);
            }

            return $base;
        })->values()->all();

        return view('topics.show', [
            'topic' => [
                'id' => $topic->id,
                'title' => $topic->title,
                'status' => $topic->status,
                'stage' => [
                    'id' => $topic->stage->id,
                    'title' => $topic->stage->title,
                ],
                'goal' => [
                    'id' => $topic->stage->goal->id,
                    'title' => $topic->stage->goal->title,
                ],
                'has_locked_items' => $topic->hasLockedItems(),
            ],
            'active_session_task_id' => $activeSession?->task_id,
            'tasks' => $tasksData,
        ]);
    }

    public function update(UpdateTopicRequest $request, Topic $topic): RedirectResponse
    {
        Gate::authorize('update', $topic);

        $topic->update($request->validated());

        return back()->with('success', 'Topik berhasil diperbarui.');
    }

    public function destroy(Topic $topic): RedirectResponse
    {
        abort_unless($topic->stage?->goal?->user_id === auth()->id(), 403);

        $response = Gate::inspect('delete', $topic);
        if ($response->denied()) {
            return back()->with('error', $response->message() ?: 'Topik tidak bisa dihapus.');
        }

        $goalId = $topic->stage?->goal_id;
        $topic->delete();

        return redirect()
            ->route('goals.show', $goalId)
            ->with('success', 'Topik berhasil dihapus.');
    }

    public function reorder(ReorderTopicsRequest $request, Stage $stage): RedirectResponse
    {
        Gate::authorize('update', $stage);

        $validated = $request->validated();

        if (! empty($validated['topic_ids'])) {
            $ids = array_map('intval', $validated['topic_ids']);
            DB::transaction(function () use ($stage, $ids): void {
                foreach ($ids as $pos => $id) {
                    $stage->topics()->where('id', $id)->update(['position' => $pos + 1]);
                }
            });

            return back()->with('success', 'Urutan topik berhasil diperbarui.');
        }

        $topicId = (int) $validated['topic_id'];
        $direction = (string) $validated['direction'];

        $topics = $stage->topics()->orderBy('position')->orderBy('id')->get()->values();
        $index = $topics->search(fn (Topic $t) => $t->id === $topicId);

        if ($index !== false) {
            $targetIndex = $direction === 'up' ? $index - 1 : $index + 1;
            if ($targetIndex >= 0 && $targetIndex < $topics->count()) {
                DB::transaction(function () use ($topics, $index, $targetIndex): void {
                    $ordered = $topics->all();
                    [$ordered[$index], $ordered[$targetIndex]] = [$ordered[$targetIndex], $ordered[$index]];

                    foreach ($ordered as $pos => $item) {
                        $item->update(['position' => $pos + 1]);
                    }
                });
            }
        }

        return back()->with('success', 'Urutan topik berhasil diperbarui.');
    }
}
