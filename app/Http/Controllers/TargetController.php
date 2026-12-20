<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTargetRequest;
use App\Http\Requests\UpdateTargetRequest;
use App\Models\Target;
use App\Services\TargetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TargetController extends Controller
{
    public function __construct(
        private readonly TargetService $targetService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $targets = $this->targetService->listForUser($user);
        $goals = $user->goals()
            ->orderBy('title')
            ->get(['id', 'title', 'status'])
            ->map(fn ($g) => ['id' => $g->id, 'title' => $g->title, 'status' => $g->status])
            ->values()
            ->all();

        return view('targets.index', [
            'targets' => $targets,
            'goals' => $goals,
        ]);
    }

    public function store(StoreTargetRequest $request): RedirectResponse
    {
        $this->targetService->create($request->user(), $request->validated());

        return back()->with('success', 'Target belajar berhasil ditambahkan.');
    }

    public function update(UpdateTargetRequest $request, Target $target): RedirectResponse
    {
        Gate::authorize('update', $target);

        $validated = $request->validated();
        $isRecurring = $request->has('is_recurring')
            ? $request->boolean('is_recurring')
            : (bool) $target->is_recurring;

        $target->update([
            'title' => isset($validated['title']) && trim((string) $validated['title']) !== '' ? trim((string) $validated['title']) : null,
            'period_type' => $validated['period_type'],
            'metric_type' => $validated['metric_type'],
            'target_value' => (int) $validated['target_value'],
            'goal_id' => $validated['goal_id'] ?? null,
            'is_recurring' => $isRecurring,
            'period_start' => $isRecurring ? null : ($validated['period_start'] ?? $target->period_start),
            'period_end' => $isRecurring ? null : ($validated['period_end'] ?? $target->period_end),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $target->is_active,
        ]);

        return back()->with('success', 'Target belajar berhasil diperbarui.');
    }

    public function destroy(Target $target): RedirectResponse
    {
        Gate::authorize('delete', $target);

        $target->delete();

        return back()->with('success', 'Target belajar berhasil dihapus.');
    }
}
