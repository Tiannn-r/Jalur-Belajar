<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use App\Models\Topic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class TaskController extends Controller
{
    public function store(StoreTaskRequest $request, Topic $topic): RedirectResponse
    {
        $nextPosition = (int) $topic->tasks()->max('position') + 1;

        $topic->tasks()->create([
            'title' => $request->validated('title'),
            'is_done' => false,
            'position' => $nextPosition,
        ]);

        return back()->with('success', 'Sub-tugas ditambahkan.');
    }

    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse
    {
        $task->update($request->validated());

        return back()->with('success', 'Sub-tugas diperbarui.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        Gate::authorize('delete', $task);

        $task->delete();

        return back()->with('success', 'Sub-tugas dihapus.');
    }
}
