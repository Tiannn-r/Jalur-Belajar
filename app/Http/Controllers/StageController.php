<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReorderStagesRequest;
use App\Http\Requests\StoreStageRequest;
use App\Http\Requests\UpdateStageRequest;
use App\Models\Goal;
use App\Models\Stage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class StageController extends Controller
{
    public function store(StoreStageRequest $request, Goal $goal): RedirectResponse
    {
        Gate::authorize('update', $goal);

        $nextPosition = (int) $goal->stages()->max('position') + 1;

        Stage::create([
            'goal_id' => $goal->id,
            'title' => $request->validated('title'),
            'description' => $request->validated('description'),
            'position' => $nextPosition,
        ]);

        return back()->with('success', 'Tahap berhasil ditambahkan.');
    }

    public function update(UpdateStageRequest $request, Stage $stage): RedirectResponse
    {
        Gate::authorize('update', $stage);

        $stage->update($request->validated());

        return back()->with('success', 'Tahap berhasil diperbarui.');
    }

    public function destroy(Stage $stage): RedirectResponse
    {
        abort_unless($stage->goal?->user_id === auth()->id(), 403);

        $response = Gate::inspect('delete', $stage);
        if ($response->denied()) {
            return back()->with('error', $response->message() ?: 'Tahap tidak bisa dihapus.');
        }

        $stage->delete();

        return back()->with('success', 'Tahap berhasil dihapus.');
    }

    public function reorder(ReorderStagesRequest $request, Goal $goal): RedirectResponse
    {
        Gate::authorize('update', $goal);

        $validated = $request->validated();

        if (! empty($validated['stage_ids'])) {
            $ids = array_map('intval', $validated['stage_ids']);
            DB::transaction(function () use ($goal, $ids): void {
                foreach ($ids as $pos => $id) {
                    $goal->stages()->where('id', $id)->update(['position' => $pos + 1]);
                }
            });

            return back()->with('success', 'Urutan tahap berhasil diperbarui.');
        }

        $stageId = (int) $validated['stage_id'];
        $direction = (string) $validated['direction'];

        $stages = $goal->stages()->orderBy('position')->orderBy('id')->get()->values();
        $index = $stages->search(fn (Stage $s) => $s->id === $stageId);

        if ($index !== false) {
            $targetIndex = $direction === 'up' ? $index - 1 : $index + 1;
            if ($targetIndex >= 0 && $targetIndex < $stages->count()) {
                DB::transaction(function () use ($stages, $index, $targetIndex): void {
                    $ordered = $stages->all();
                    [$ordered[$index], $ordered[$targetIndex]] = [$ordered[$targetIndex], $ordered[$index]];

                    foreach ($ordered as $pos => $item) {
                        $item->update(['position' => $pos + 1]);
                    }
                });
            }
        }

        return back()->with('success', 'Urutan tahap berhasil diperbarui.');
    }
}
