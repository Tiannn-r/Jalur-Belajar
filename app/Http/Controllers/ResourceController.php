<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreResourceRequest;
use App\Http\Requests\UpdateResourceRequest;
use App\Models\Resource;
use App\Models\Topic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ResourceController extends Controller
{
    public function store(StoreResourceRequest $request, Topic $topic): RedirectResponse
    {
        Gate::authorize('update', $topic);

        Resource::create([
            ...$request->validated(),
            'topic_id' => $topic->id,
            'is_done' => false,
        ]);

        return back()->with('success', 'Sumber belajar berhasil ditambahkan.');
    }

    public function update(UpdateResourceRequest $request, Resource $resource): RedirectResponse
    {
        $response = Gate::inspect('update', $resource);
        if ($response->denied()) {
            return back()->with('error', $response->message() ?: 'Sumber belajar tidak bisa diubah.');
        }

        $resource->update($request->validated());

        return back()->with('success', 'Sumber belajar berhasil diperbarui.');
    }

    public function destroy(Request $request, Resource $resource): RedirectResponse|JsonResponse
    {
        abort_unless($resource->topic?->stage?->goal?->user_id === $request->user()->id, 403);
        $response = Gate::inspect('delete', $resource);
        if ($response->denied()) {
            $message = $response->message() ?: 'Sumber belajar terkunci tidak bisa dihapus.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 403);
            }

            return back()->with('error', $message);
        }

        $resource->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Sumber belajar berhasil dihapus.']);
        }

        return back()->with('success', 'Sumber belajar berhasil dihapus.');
    }
}
