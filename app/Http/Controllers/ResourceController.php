<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreResourceRequest;
use App\Http\Requests\UpdateResourceRequest;
use App\Models\Resource;
use App\Models\Topic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ResourceController extends Controller
{
    public function store(StoreResourceRequest $request, Topic $topic): RedirectResponse
    {
        $topic->resources()->create([
            'title' => $request->validated('title'),
            'type' => $request->validated('type'),
            'url' => $request->validated('url'),
            'is_done' => false,
        ]);

        return back()->with('success', 'Sumber belajar disimpan.');
    }

    public function update(UpdateResourceRequest $request, Resource $resource): RedirectResponse
    {
        $resource->update($request->validated());

        return back()->with('success', 'Sumber belajar diperbarui.');
    }

    public function destroy(Resource $resource): RedirectResponse
    {
        Gate::authorize('delete', $resource);

        $resource->delete();

        return back()->with('success', 'Sumber belajar dihapus.');
    }
}
