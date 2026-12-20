<?php

namespace App\Http\Controllers;

use App\Http\Requests\RateFlashcardRequest;
use App\Http\Requests\StoreFlashcardRequest;
use App\Http\Requests\UpdateFlashcardRequest;
use App\Models\Flashcard;
use App\Services\FlashcardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FlashcardController extends Controller
{
    public function __construct(
        private readonly FlashcardService $flashcardService,
    ) {}

    public function index(Request $request): View
    {
        return view('reviews.index', $this->flashcardService->dueQueueForUser($request->user()));
    }

    public function store(StoreFlashcardRequest $request): RedirectResponse|JsonResponse
    {
        $card = $this->flashcardService->create($request->user(), $request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $card->id,
                'question' => $card->question,
                'answer' => $card->answer,
                'interval_days' => (int) $card->interval_days,
                'next_review_at' => $card->next_review_at?->toDateString(),
                'message' => 'Kartu ulasan berhasil dibuat.',
            ], 201);
        }

        return back()->with('success', 'Kartu ulasan berhasil dibuat.');
    }

    public function update(UpdateFlashcardRequest $request, Flashcard $flashcard): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $flashcard);

        $flashcard->update($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $flashcard->id,
                'question' => $flashcard->question,
                'answer' => $flashcard->answer,
            ]);
        }

        return back()->with('success', 'Kartu ulasan berhasil diperbarui.');
    }

    public function destroy(Request $request, Flashcard $flashcard): RedirectResponse|JsonResponse
    {
        Gate::authorize('delete', $flashcard);

        $flashcard->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Kartu ulasan berhasil dihapus.']);
        }

        return back()->with('success', 'Kartu ulasan berhasil dihapus.');
    }

    public function rate(RateFlashcardRequest $request, Flashcard $flashcard): RedirectResponse|JsonResponse
    {
        Gate::authorize('rate', $flashcard);

        $updated = $this->flashcardService->rate(
            $request->user(),
            $flashcard,
            (string) $request->validated('rating')
        );

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $updated->id,
                'interval_days' => (int) $updated->interval_days,
                'next_review_at' => $updated->next_review_at?->toDateString(),
                'reviews_count' => (int) $updated->reviews_count,
            ]);
        }

        return back()->with('success', "Penilaian tersimpan. Jadwal ulasan berikutnya: {$updated->interval_days} hari lagi.");
    }
}
