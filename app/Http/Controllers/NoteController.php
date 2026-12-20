<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNoteRequest;
use App\Http\Requests\UpdateNoteRequest;
use App\Models\Note;
use App\Models\Topic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class NoteController extends Controller
{
    public function store(StoreNoteRequest $request, Topic $topic): RedirectResponse
    {
        Gate::authorize('update', $topic);

        Note::create([
            'topic_id' => $topic->id,
            'body' => $request->validated('body'),
        ]);

        return back()->with('success', 'Catatan berhasil ditambahkan.');
    }

    public function update(UpdateNoteRequest $request, Note $note): RedirectResponse
    {
        $response = Gate::inspect('update', $note);
        if ($response->denied()) {
            return back()->with('error', $response->message() ?: 'Catatan terkunci tidak bisa diubah.');
        }

        $note->update(['body' => $request->validated('body')]);

        return back()->with('success', 'Catatan berhasil diperbarui.');
    }

    public function destroy(Request $request, Note $note): RedirectResponse|JsonResponse
    {
        abort_unless($note->topic?->stage?->goal?->user_id === $request->user()->id, 403);
        $response = Gate::inspect('delete', $note);
        if ($response->denied()) {
            $message = $response->message() ?: 'Catatan terkunci tidak bisa dihapus.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 403);
            }

            return back()->with('error', $message);
        }

        $note->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Catatan berhasil dihapus.']);
        }

        return back()->with('success', 'Catatan berhasil dihapus.');
    }
}
