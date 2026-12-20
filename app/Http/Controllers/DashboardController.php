<?php

namespace App\Http\Controllers;

use App\Models\StudySession;
use App\Models\Task;
use App\Services\ProgressCalculator;
use App\Services\StreakQueryService;
use App\Services\StudySessionService;
use App\Services\TargetService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly StreakQueryService $streakQueryService,
        private readonly ProgressCalculator $progressCalculator,
        private readonly StudySessionService $sessionService,
        private readonly TargetService $targetService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $streak = $this->streakQueryService->forUser($user);
        $activeGoals = $this->progressCalculator->activeGoalsForDashboard($user);

        // Cek sesi yang sedang berjalan (running / on_break)
        $activeSessionModel = $this->sessionService->findActiveSession($user);
        $activeSession = $activeSessionModel ? [
            'session_id' => $activeSessionModel->id,
            'task_id' => $activeSessionModel->task_id,
            'task_title' => $activeSessionModel->task?->title ?? 'Sub-tugas',
            'topic_title' => $activeSessionModel->topic?->title ?? 'Topik',
            'goal_title' => $activeSessionModel->goal?->title ?? 'Tujuan',
            'status' => $activeSessionModel->status,
            'active_seconds' => $this->sessionService->computeActiveSeconds($activeSessionModel),
        ] : null;

        // Ambil daftar sub-tugas berstatus dijeda milik user ini (tanpa N+1)
        $pausedTasks = Task::query()
            ->where('status', Task::STATUS_DIJEDA)
            ->whereHas('topic.stage.goal', fn ($q) => $q->where('user_id', $user->id))
            ->with([
                'topic:id,stage_id,title',
                'topic.stage:id,goal_id,title',
                'topic.stage.goal:id,title',
                'studySessions' => fn ($q) => $q
                    ->where('status', StudySession::STATUS_PAUSED)
                    ->latest('ended_at')
                    ->limit(5),
            ])
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get()
            ->map(function (Task $task): array {
                $totalSeconds = (int) $task->studySessions->sum('active_seconds');
                $latest = $task->studySessions->first();

                return [
                    'task_id' => $task->id,
                    'title' => $task->title,
                    'topic_title' => $task->topic?->title ?? '',
                    'goal_title' => $task->topic?->stage?->goal?->title ?? '',
                    'saved_minutes' => $totalSeconds > 0 ? max(1, (int) round($totalSeconds / 60)) : 0,
                    'is_auto_paused' => (bool) ($latest?->is_auto_paused ?? false),
                ];
            })
            ->values()
            ->all();

        return view('dashboard', [
            'streak' => $streak,
            'active_session' => $activeSession,
            'paused_tasks' => $pausedTasks,
            'active_goals' => $activeGoals,
            'targets' => $this->targetService->listForUser($user),
        ]);
    }
}
