<?php

namespace App\Http\Controllers;

use App\Models\StudySession;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TaskHistoryController extends Controller
{
    /**
     * Halaman History permanen per sub-tugas (/tasks/{task}/history) sesuai kontrak PLAN.md 3.5.
     */
    public function index(Request $request, Task $task): View
    {
        Gate::authorize('view', $task);

        $tz = $request->user()->effectiveTimezone();

        $task->load([
            'topic:id,stage_id,title',
            'topic.stage:id,goal_id,title',
            'topic.stage.goal:id,title',
            'studySessions' => fn ($q) => $q
                ->whereIn('status', [StudySession::STATUS_PAUSED, StudySession::STATUS_COMPLETED])
                ->with(['notes:id,study_session_id,body', 'resources:id,study_session_id,title,type,url'])
                ->orderByDesc('started_at'),
        ]);

        $sessions = $task->studySessions;
        $firstSession = $sessions->last();
        $lastCompleted = $sessions->firstWhere('status', StudySession::STATUS_COMPLETED);

        $sessionsData = $sessions->map(function (StudySession $session) use ($tz): array {
            $start = $session->started_at?->copy()->timezone($tz);
            $end = $session->ended_at?->copy()->timezone($tz);

            return [
                'id' => $session->id,
                'date' => $start?->locale('id')->translatedFormat('d M Y') ?? '-',
                'started_time' => $start?->format('H:i') ?? '-',
                'ended_time' => $end?->format('H:i') ?? '-',
                'active_seconds' => (int) $session->active_seconds,
                'paused_seconds' => (int) $session->paused_seconds,
                'status' => $session->status,
                'is_auto_paused' => (bool) $session->is_auto_paused,
                'reflection' => $session->reflection,
                'notes' => $session->notes->map(fn ($n) => [
                    'id' => $n->id,
                    'body' => $n->body,
                ])->values()->all(),
                'resources' => $session->resources->map(fn ($r) => [
                    'id' => $r->id,
                    'title' => $r->title,
                    'type' => $r->type,
                    'url' => $r->url,
                ])->values()->all(),
            ];
        })->values()->all();

        return view('tasks.history', [
            'task' => [
                'id' => $task->id,
                'title' => $task->title,
                'status' => $task->isLocked() ? Task::STATUS_SELESAI : ($task->status ?: Task::STATUS_BELUM),
                'is_locked' => $task->isLocked(),
                'topic_id' => $task->topic_id,
                'topic_title' => $task->topic?->title ?? '',
                'goal_id' => $task->topic?->stage?->goal_id,
                'goal_title' => $task->topic?->stage?->goal?->title ?? '',
                'total_active_seconds' => (int) $sessions->sum('active_seconds'),
                'total_paused_seconds' => (int) $sessions->sum('paused_seconds'),
                'sessions_count' => $sessions->count(),
                'first_started_at' => $firstSession?->started_at?->timezone($tz)->locale('id')->translatedFormat('d M Y'),
                'completed_at' => ($task->completed_at ?? $lastCompleted?->ended_at)?->timezone($tz)->locale('id')->translatedFormat('d M Y'),
            ],
            'sessions' => $sessionsData,
        ]);
    }
}
