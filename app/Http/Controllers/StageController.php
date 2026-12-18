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
        $nextPosition = (int) $goal->stages()->max('position') + 1;

        $goal->stages()->create([
            'title' => $request->validated('title'),
            'description' => $request->validated('description'),
            'position' => $nextPosition,
        ]);

        return redirect()
            ->route('goals.show', $goal)
            ->with('success', 'Tahap baru berhasil ditambahkan.');
    }

    public function update(UpdateStageRequest $request, Stage $stage): RedirectResponse
    {
        $stage->update($request->validated());

        return redirect()
            ->route('goals.show', $stage->goal_id)
            ->with('success', 'Tahap berhasil diperbarui.');
    }

    public function destroy(Stage $stage): RedirectResponse
    {
        Gate::authorize('delete', $stage);

        $goalId = $stage->goal_id;
        $stage->delete();

        return redirect()
            ->route('goals.show', $goalId)
            ->with('success', 'Tahap berhasil dihapus.');
    }

    public function reorder(ReorderStagesRequest $request, Goal $goal): RedirectResponse
    {
        $stageIds = $request->validated('stage_ids');

        // Hanya perbarui tahap yang benar-benar milik tujuan ini
        DB::transaction(function () use ($goal, $stageIds) {
            foreach ($stageIds as $index => $stageId) {
                $goal->stages()
                    ->where('id', $stageId)
                    ->update(['position' => $index + 1]);
            }
        });

        return back()->with('success', 'Urutan tahap diperbarui.');
    }
}
