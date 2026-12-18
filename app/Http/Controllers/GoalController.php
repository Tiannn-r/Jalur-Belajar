<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGoalRequest;
use App\Http\Requests\UpdateGoalRequest;
use App\Http\Requests\UpdateGoalStatusRequest;
use App\Models\Goal;
use App\Models\ImportBatch;
use App\Models\Topic;
use App\Services\ProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class GoalController extends Controller
{
    public function __construct(private readonly ProgressService $progressService)
    {
    }

    public function index(Request $request): View
    {
        $currentStatus = (string) $request->query('status', 'semua');

        $query = Goal::query()
            ->where('user_id', $request->user()->id)
            ->withCount([
                'topics',
                'topics as completed_topics_count' => fn ($q) => $q->where('topics.status', Topic::STATUS_SELESAI),
            ])
            ->latest('updated_at');

        if ($currentStatus !== 'semua' && in_array($currentStatus, Goal::STATUSES, true)) {
            $query->where('status', $currentStatus);
        } else {
            $currentStatus = 'semua';
        }

        $goals = $query->paginate(10)->withQueryString();
        $goals->getCollection()->transform(function (Goal $goal) {
            $goal->setAttribute(
                'progress_percent',
                $this->progressService->calculatePercent((int) $goal->completed_topics_count, (int) $goal->topics_count)
            );
            $goal->setAttribute('icon_text', mb_strtoupper(mb_substr($goal->title, 0, 2)));

            return $goal;
        });

        return view('goals.index', [
            'goals' => $goals,
            'currentStatus' => $currentStatus,
        ]);
    }

    public function create(): View
    {
        return view('goals.create');
    }

    public function store(StoreGoalRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $goal = $request->user()->goals()->create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'motivation' => $validated['motivation'] ?? null,
            'start_level' => $validated['start_level'] ?? null,
            'target_level' => $validated['target_level'] ?? null,
            'start_date' => $validated['start_date'] ?? null,
            'target_date' => $validated['target_date'] ?? null,
            'priority' => $validated['priority'] ?? 'sedang',
            'status' => $validated['status'] ?? Goal::STATUS_AKTIF,
        ]);

        return redirect()
            ->route('goals.show', $goal)
            ->with('success', 'Tujuan belajar berhasil dibuat.');
    }

    public function show(Goal $goal): View
    {
        Gate::authorize('view', $goal);

        // Eager loading bertingkat + withCount untuk mencegah query N+1
        $goal->load([
            'stages' => fn ($q) => $q->orderBy('position')->withCount([
                'topics',
                'topics as completed_topics_count' => fn ($tq) => $tq->where('status', Topic::STATUS_SELESAI),
            ]),
            'stages.topics' => fn ($q) => $q->orderBy('position')->withCount([
                'tasks',
                'tasks as completed_tasks_count' => fn ($tq) => $tq->where('is_done', true),
                'resources',
                'notes',
            ]),
        ]);

        $totalTopics = (int) $goal->stages->sum('topics_count');
        $completedTopics = (int) $goal->stages->sum('completed_topics_count');

        $goal->setAttribute('topics_count', $totalTopics);
        $goal->setAttribute('completed_topics_count', $completedTopics);
        $goal->setAttribute('progress_percent', $this->progressService->calculatePercent($completedTopics, $totalTopics));

        $latestImportBatch = $goal->importBatches()
            ->where('status', ImportBatch::STATUS_COMPLETED)
            ->latest('created_at')
            ->first();

        return view('goals.show', [
            'goal' => $goal,
            'latestImportBatch' => $latestImportBatch,
        ]);
    }

    public function edit(Goal $goal): View
    {
        Gate::authorize('update', $goal);

        return view('goals.edit', ['goal' => $goal]);
    }

    public function update(UpdateGoalRequest $request, Goal $goal): RedirectResponse
    {
        $goal->update($request->validated());

        return redirect()
            ->route('goals.show', $goal)
            ->with('success', 'Tujuan belajar berhasil diperbarui.');
    }

    public function updateStatus(UpdateGoalStatusRequest $request, Goal $goal): RedirectResponse
    {
        $goal->update(['status' => $request->validated('status')]);

        return back()->with('success', 'Status tujuan diperbarui.');
    }

    public function destroy(Goal $goal): RedirectResponse
    {
        Gate::authorize('delete', $goal);

        $goal->delete();

        return redirect()
            ->route('goals.index')
            ->with('success', 'Tujuan belajar berhasil dihapus.');
    }
}
