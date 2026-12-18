<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNoteRequest;
use App\Http\Requests\UpdateNoteRequest;
use App\Models\Note;
use App\Models\Topic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class NoteController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $query = Note::query()
            ->with(['topic.stage.goal'])
            ->whereHas('topic.stage.goal', fn ($q) => $q->where('user_id', $request->user()->id))
            ->latest('updated_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('body', 'like', '%'.$search.'%')
                    ->orWhereHas('topic', fn ($tq) => $tq->where('title', 'like', '%'.$search.'%'));
            });
        }

        $notes = $query->paginate(15)->withQueryString();

        return view('notes.index', [
            'notes' => $notes,
            'search' => $search,
        ]);
    }

    public function store(StoreNoteRequest $request, Topic $topic): RedirectResponse
    {
        $topic->notes()->create([
            'body' => $request->validated('body'),
        ]);

        return back()->with('success', 'Catatan disimpan.');
    }

    public function update(UpdateNoteRequest $request, Note $note): RedirectResponse
    {
        $note->update($request->validated());

        return back()->with('success', 'Catatan diperbarui.');
    }

    public function destroy(Note $note): RedirectResponse
    {
        Gate::authorize('delete', $note);

        $note->delete();

        return back()->with('success', 'Catatan dihapus.');
    }
}
