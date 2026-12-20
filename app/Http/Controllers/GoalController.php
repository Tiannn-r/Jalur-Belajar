<?php

namespace App\Http\Controllers;

use App\Http\Requests\DestroyGoalRequest;
use App\Http\Requests\StoreGoalRequest;
use App\Http\Requests\UpdateGoalRequest;
use App\Http\Requests\UpdateGoalStatusRequest;
use App\Models\Goal;
use App\Models\ImportBatch;
use App\Models\Stage;
use App\Models\Topic;
use App\Services\ProgressCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class GoalController extends Controller
{
    public function __construct(
        private readonly ProgressCalculator $progressCalculator,
    ) {}

    public function index(Request $request): View
    {
        $currentStatus = (string) $request->query('status', 'semua');
        $filter = in_array($currentStatus, Goal::STATUSES, true) ? $currentStatus : null;

        $goals = $this->progressCalculator->goalsIndexList($request->user(), $filter);

        return view('goals.index', [
            'goals' => $goals,
            'currentStatus' => $filter ?? 'semua',
        ]);
    }

    public function create(): View
    {
        return view('goals.create');
    }

    public function store(StoreGoalRequest $request): RedirectResponse
    {
        $goal = Goal::create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return redirect()
            ->route('goals.show', $goal)
            ->with('success', 'Tujuan belajar berhasil dibuat.');
    }

    public function show(Request $request, Goal $goal): View
    {
        Gate::authorize('view', $goal);

        $goal->load([
            'stages' => fn ($q) => $q->orderBy('position'),
            'stages.topics' => fn ($q) => $q->orderBy('position')->with(['tasks:id,topic_id,status,is_done']),
        ]);

        $progress = $this->progressCalculator->forGoal($goal);
        $tz = $request->user()->effectiveTimezone();

        $latestBatch = $goal->importBatches()
            ->where('status', ImportBatch::STATUS_COMPLETED)
            ->latest('id')
            ->first();

        $hasLockedGoal = false;
        $stagesData = $goal->stages->map(function (Stage $stage) use (&$hasLockedGoal): array {
            $topicsData = $stage->topics->map(function (Topic $topic) use (&$hasLockedGoal): array {
                $tasksCount = $topic->tasks->count();
                $completedTasks = $topic->tasks->filter(fn ($t) => $t->isLocked())->count();
                $topicHasLocked = $completedTasks > 0;
                if ($topicHasLocked) {
                    $hasLockedGoal = true;
                }

                return [
                    'id' => $topic->id,
                    'title' => $topic->title,
                    'status' => $topic->status,
                    'estimated_hours' => $topic->estimated_hours !== null ? (float) $topic->estimated_hours : null,
                    'due_date' => $topic->due_date?->toDateString(),
                    'tasks_count' => $tasksCount,
                    'completed_tasks_count' => $completedTasks,
                    'has_locked_items' => $topicHasLocked,
                ];
            })->values()->all();

            $completedTopics = $stage->topics->where('status', Topic::STATUS_SELESAI)->count();
            $totalTopics = $stage->topics->count();
            $stageHasLocked = collect($topicsData)->contains(fn ($t) => $t['has_locked_items']);

            return [
                'id' => $stage->id,
                'title' => $stage->title,
                'description' => $stage->description,
                'position' => $stage->position,
                'is_completed' => $totalTopics > 0 && $completedTopics === $totalTopics,
                'has_locked_items' => $stageHasLocked,
                'completed_topics_count' => $completedTopics,
                'topics_count' => $totalTopics,
                'topics' => $topicsData,
            ];
        })->values()->all();

        return view('goals.show', [
            'goal' => [
                'id' => $goal->id,
                'title' => $goal->title,
                'description' => $goal->description,
                'motivation' => $goal->motivation,
                'status' => $goal->status,
                'priority' => $goal->priority,
                'target_date' => $goal->target_date?->toDateString(),
                'progress_percent' => $progress['percent'],
                'completed_topics_count' => $progress['completed'],
                'topics_count' => $progress['total'],
                'has_locked_items' => $hasLockedGoal,
            ],
            'latest_import_batch' => $latestBatch ? [
                'id' => $latestBatch->id,
                'created_at_human' => $latestBatch->created_at?->timezone($tz)->translatedFormat('d M Y, H:i'),
            ] : null,
            'stages' => $stagesData,
        ]);
    }

    public function edit(Goal $goal): View
    {
        Gate::authorize('update', $goal);

        return view('goals.edit', [
            'goal' => $goal,
        ]);
    }

    public function update(UpdateGoalRequest $request, Goal $goal): RedirectResponse
    {
        Gate::authorize('update', $goal);

        $goal->update($request->validated());

        return redirect()
            ->route('goals.show', $goal)
            ->with('success', 'Perubahan tujuan berhasil disimpan.');
    }

    public function updateStatus(UpdateGoalStatusRequest $request, Goal $goal): RedirectResponse
    {
        Gate::authorize('update', $goal);

        $goal->update(['status' => $request->validated('status')]);

        return back()->with('success', 'Status tujuan berhasil diperbarui.');
    }

    public function destroy(DestroyGoalRequest $request, Goal $goal): RedirectResponse
    {
        Gate::authorize('delete', $goal);

        $goal->delete();

        return redirect()
            ->route('goals.index')
            ->with('success', 'Tujuan beserta seluruh datanya berhasil dihapus.');
    }
}
