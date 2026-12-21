<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveReflectionRequest;
use App\Http\Requests\StoreSessionNoteRequest;
use App\Http\Requests\StoreSessionResourceRequest;
use App\Models\Note;
use App\Models\Resource;
use App\Models\StudySession;
use App\Models\Task;
use App\Services\StreakQueryService;
use App\Services\StudySessionService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FocusSessionController extends Controller
{
    public function __construct(
        private readonly StudySessionService $sessionService,
        private readonly StreakQueryService $streakQueryService,
    ) {}

    /**
     * Halaman Mode Fokus (/tasks/{task}/focus) sesuai kontrak PLAN.md Bagian 3.4.
     * Jika belum ada sesi aktif pada sub-tugas ini, otomatis memulai sesi (atau menolak jika ada sesi lain berjalan).
     */
    public function show(Request $request, Task $task): View|RedirectResponse
    {
        $response = Gate::inspect('focus', $task);
        if ($response->denied()) {
            return redirect()
                ->route('topics.show', $task->topic_id)
                ->with('error', $response->message() ?: 'Sub-tugas tidak dapat dibuka di Mode Fokus.');
        }

        $user = $request->user();

        try {
            $session = $this->sessionService->start($user, $task);
        } catch (DomainException $e) {
            return redirect()
                ->route('topics.show', $task->topic_id)
                ->with('error', $e->getMessage());
        }

        $tz = $user->effectiveTimezone();
        $task->load(['topic:id,stage_id,title', 'topic.stage:id,goal_id', 'topic.stage.goal:id,title']);

        $priorActiveSeconds = (int) StudySession::query()
            ->where('task_id', $task->id)
            ->where('id', '!=', $session->id)
            ->whereIn('status', [StudySession::STATUS_PAUSED, StudySession::STATUS_COMPLETED])
            ->sum('active_seconds');

        $resources = Resource::query()
            ->where('task_id', $task->id)
            ->orderByDesc('id')
            ->get()
            ->map(fn (Resource $r) => [
                'id' => $r->id,
                'title' => $r->title,
                'type' => $r->type,
                'url' => $r->url,
                'study_session_id' => $r->study_session_id,
            ])
            ->values()
            ->all();

        $notes = Note::query()
            ->where('task_id', $task->id)
            ->orderByDesc('id')
            ->get()
            ->map(fn (Note $n) => [
                'id' => $n->id,
                'body' => $n->body,
                'study_session_id' => $n->study_session_id,
                'created_at_human' => $n->created_at?->timezone($tz)->format('H:i'),
            ])
            ->values()
            ->all();

        $now = now()->timezone($tz);
        $streak = $this->streakQueryService->forUser($user);

        return view('focus.show', [
            'task' => [
                'id' => $task->id,
                'title' => $task->title,
                'status' => $task->status,
                'topic' => [
                    'id' => $task->topic->id,
                    'title' => $task->topic->title,
                ],
                'goal' => [
                    'id' => $task->topic->stage->goal->id,
                    'title' => $task->topic->stage->goal->title,
                ],
            ],
            'session' => [
                'id' => $session->id,
                'status' => $session->status,
                'started_at' => $session->started_at?->timezone($tz)->toIso8601String(),
                'paused_at' => $session->paused_at?->timezone($tz)->toIso8601String(),
                'paused_seconds' => $this->sessionService->computePausedSeconds($session),
                'prior_active_seconds' => $priorActiveSeconds,
                'server_now' => $now->toIso8601String(),
                'computed_active_seconds' => $this->sessionService->computeActiveSeconds($session),
                'last_heartbeat_at' => $session->last_heartbeat_at?->timezone($tz)->toIso8601String(),
            ],
            'resources' => $resources,
            'notes' => $notes,
            'will_light_streak_today' => ! $streak['is_lit_today'],
            'streak_current' => (int) $streak['current'],
            'streak_longest' => (int) $streak['longest'],
        ]);
    }

    /**
     * AJAX: Mulai / lanjutkan sesi fokus (kembalikan 409 jika sudah ada sesi lain berjalan).
     */
    public function start(Request $request, Task $task): JsonResponse
    {
        $response = Gate::inspect('focus', $task);
        if ($response->denied()) {
            return response()->json(['message' => $response->message() ?: 'Akses ditolak.'], 403);
        }

        try {
            $session = $this->sessionService->start($request->user(), $task);
        } catch (DomainException $e) {
            $active = $this->sessionService->findActiveSession($request->user());

            return response()->json([
                'message' => $e->getMessage(),
                'active_session' => $active ? [
                    'session_id' => $active->id,
                    'task_id' => $active->task_id,
                    'focus_url' => route('focus.show', $active->task_id),
                ] : null,
            ], 409);
        }

        return response()->json([
            'session_id' => $session->id,
            'status' => $session->status,
            'started_at' => $session->started_at?->toIso8601String(),
            'computed_active_seconds' => $this->sessionService->computeActiveSeconds($session),
        ]);
    }

    public function break(StudySession $session): JsonResponse
    {
        Gate::authorize('update', $session);

        try {
            $updated = $this->sessionService->break($session);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'session_id' => $updated->id,
            'status' => $updated->status,
            'paused_at' => $updated->paused_at?->toIso8601String(),
            'paused_seconds' => $this->sessionService->computePausedSeconds($updated),
            'computed_active_seconds' => $this->sessionService->computeActiveSeconds($updated),
        ]);
    }

    public function resume(StudySession $session): JsonResponse
    {
        Gate::authorize('update', $session);

        try {
            $updated = $this->sessionService->resume($session);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'session_id' => $updated->id,
            'status' => $updated->status,
            'paused_seconds' => (int) $updated->paused_seconds,
            'computed_active_seconds' => $this->sessionService->computeActiveSeconds($updated),
        ]);
    }

    public function heartbeat(StudySession $session): JsonResponse
    {
        Gate::authorize('update', $session);

        try {
            $payload = $this->sessionService->heartbeat($session);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($payload);
    }

    public function saveExit(StudySession $session): JsonResponse
    {
        Gate::authorize('update', $session);

        try {
            $updated = $this->sessionService->saveAndExit($session);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'session_id' => $updated->id,
            'status' => $updated->status,
            'active_seconds' => (int) $updated->active_seconds,
            'redirect_url' => route('topics.show', $updated->topic_id),
        ]);
    }

    public function discardExit(StudySession $session): JsonResponse
    {
        Gate::authorize('update', $session);

        try {
            $updated = $this->sessionService->discardAndExit($session);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'session_id' => $updated->id,
            'status' => $updated->status,
            'redirect_url' => route('topics.show', $updated->topic_id),
        ]);
    }

    public function finish(StudySession $session): JsonResponse
    {
        Gate::authorize('update', $session);

        try {
            $result = $this->sessionService->finish($session);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($result);
    }

    public function saveReflection(SaveReflectionRequest $request, StudySession $session): JsonResponse
    {
        Gate::authorize('update', $session);

        try {
            $updated = $this->sessionService->saveReflection($session, $request->validated('reflection'));
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'session_id' => $updated->id,
            'reflection' => $updated->reflection,
            'redirect_url' => route('topics.show', $updated->topic_id),
        ]);
    }

    public function discardProgress(Request $request, Task $task): RedirectResponse|JsonResponse
    {
        $response = Gate::inspect('update', $task);
        if ($response->denied()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $response->message() ?: 'Akses ditolak.'], 403);
            }

            return back()->with('error', $response->message() ?: 'Akses ditolak.');
        }

        try {
            $this->sessionService->discardProgress($request->user(), $task);
        } catch (DomainException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Progres sesi dijeda berhasil dibuang.']);
        }

        return back()->with('success', 'Progres sesi dijeda berhasil dibuang.');
    }

    public function storeResource(StoreSessionResourceRequest $request, StudySession $session): JsonResponse
    {
        Gate::authorize('update', $session);

        if (! $session->isActive()) {
            return response()->json(['message' => 'Sumber belajar hanya dapat ditambahkan saat sesi berjalan.'], 422);
        }

        $resource = Resource::create([
            'topic_id' => $session->topic_id,
            'task_id' => $session->task_id,
            'study_session_id' => $session->id,
            'title' => $request->validated('title'),
            'type' => $request->validated('type'),
            'url' => $request->validated('url'),
            'is_done' => false,
        ]);

        return response()->json([
            'id' => $resource->id,
            'title' => $resource->title,
            'type' => $resource->type,
            'url' => $resource->url,
            'study_session_id' => $resource->study_session_id,
        ], 201);
    }

    public function storeNote(StoreSessionNoteRequest $request, StudySession $session): JsonResponse
    {
        Gate::authorize('update', $session);

        if (! $session->isActive()) {
            return response()->json(['message' => 'Catatan hanya dapat ditambahkan saat sesi berjalan.'], 422);
        }

        $note = Note::create([
            'topic_id' => $session->topic_id,
            'task_id' => $session->task_id,
            'study_session_id' => $session->id,
            'body' => $request->validated('body'),
        ]);

        $tz = $request->user()->effectiveTimezone();

        return response()->json([
            'id' => $note->id,
            'body' => $note->body,
            'study_session_id' => $note->study_session_id,
            'created_at_human' => $note->created_at?->timezone($tz)->format('H:i'),
        ], 201);
    }
}
