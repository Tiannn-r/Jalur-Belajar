<?php

namespace App\Services;

use App\Models\Goal;
use App\Models\Stage;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Support\Collection;

class ProgressService
{
    /**
     * Hitung persentase progres dari jumlah selesai dan total.
     */
    public function calculatePercent(int $completed, int $total): int
    {
        if ($total <= 0) {
            return 0;
        }

        return (int) round(($completed / $total) * 100);
    }

    /**
     * Hitung progres satu tujuan belajar (mengabaikan topik yang di-soft-delete).
     *
     * @return array{total: int, completed: int, percent: int}
     */
    public function goalStats(Goal $goal): array
    {
        $total = (int) ($goal->topics_count ?? $goal->topics()->count());
        $completed = (int) ($goal->completed_topics_count ?? $goal->topics()
            ->where('topics.status', Topic::STATUS_SELESAI)
            ->count());

        return [
            'total' => $total,
            'completed' => $completed,
            'percent' => $this->calculatePercent($completed, $total),
        ];
    }

    /**
     * Hitung progres satu tahap (mengabaikan topik yang di-soft-delete).
     *
     * @return array{total: int, completed: int, percent: int}
     */
    public function stageStats(Stage $stage): array
    {
        $total = (int) ($stage->topics_count ?? $stage->topics()->count());
        $completed = (int) ($stage->completed_topics_count ?? $stage->topics()
            ->where('status', Topic::STATUS_SELESAI)
            ->count());

        return [
            'total' => $total,
            'completed' => $completed,
            'percent' => $this->calculatePercent($completed, $total),
        ];
    }

    /**
     * Temukan topik yang sedang dipelajari (atau topik belum mulai pertama di tujuan aktif).
     */
    public function findCurrentTopic(User $user): ?Topic
    {
        $inProgress = Topic::query()
            ->with(['stage.goal'])
            ->where('status', Topic::STATUS_SEDANG)
            ->whereHas('stage.goal', function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->where('status', Goal::STATUS_AKTIF);
            })
            ->latest('updated_at')
            ->first();

        if ($inProgress) {
            return $inProgress;
        }

        return Topic::query()
            ->with(['stage.goal'])
            ->where('status', Topic::STATUS_BELUM_MULAI)
            ->whereHas('stage.goal', function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->where('status', Goal::STATUS_AKTIF);
            })
            ->orderBy('position')
            ->first();
    }

    /**
     * Susun data ringkasan Dashboard untuk satu pengguna tanpa query N+1.
     *
     * @return array<string, mixed>
     */
    public function getDashboardData(User $user): array
    {
        // Eager count untuk seluruh tujuan aktif sekaligus (hindari N+1)
        $activeGoals = Goal::query()
            ->where('user_id', $user->id)
            ->where('status', Goal::STATUS_AKTIF)
            ->withCount([
                'topics',
                'topics as completed_topics_count' => fn ($query) => $query->where('topics.status', Topic::STATUS_SELESAI),
            ])
            ->latest('updated_at')
            ->get()
            ->map(function (Goal $goal) {
                $goal->setAttribute(
                    'progress_percent',
                    $this->calculatePercent((int) $goal->completed_topics_count, (int) $goal->topics_count)
                );

                return $goal;
            });

        $totalTopics = (int) $activeGoals->sum('topics_count');
        $completedTopics = (int) $activeGoals->sum('completed_topics_count');
        $averageProgress = $this->calculatePercent($completedTopics, $totalTopics);

        $nextTopicModel = $this->findCurrentTopic($user);
        $nextTopic = $nextTopicModel ? (object) [
            'id' => $nextTopicModel->id,
            'title' => $nextTopicModel->title,
            'status' => $nextTopicModel->status,
            'estimated_hours' => $nextTopicModel->estimated_hours,
            'due_date' => $nextTopicModel->due_date?->translatedFormat('d M Y'),
            'goal_title' => $nextTopicModel->stage?->goal?->title,
            'stage_title' => $nextTopicModel->stage?->title,
        ] : null;

        /** @var Collection<int, object> $upcomingTopics */
        $upcomingTopics = Topic::query()
            ->with(['stage.goal'])
            ->where('status', '!=', Topic::STATUS_SELESAI)
            ->whereNotNull('due_date')
            ->whereBetween('due_date', [now()->startOfDay(), now()->addDays(14)->endOfDay()])
            ->whereHas('stage.goal', fn ($q) => $q->where('user_id', $user->id))
            ->orderBy('due_date')
            ->limit(5)
            ->get()
            ->map(fn (Topic $topic) => (object) [
                'id' => $topic->id,
                'title' => $topic->title,
                'goal_title' => $topic->stage?->goal?->title,
                'due_date' => $topic->due_date?->translatedFormat('d M Y'),
                'status' => $topic->status,
            ]);

        /** @var Collection<int, object> $recentCompletedTopics */
        $recentCompletedTopics = Topic::query()
            ->with(['stage.goal'])
            ->where('status', Topic::STATUS_SELESAI)
            ->whereNotNull('completed_at')
            ->whereHas('stage.goal', fn ($q) => $q->where('user_id', $user->id))
            ->latest('completed_at')
            ->limit(5)
            ->get()
            ->map(fn (Topic $topic) => (object) [
                'id' => $topic->id,
                'title' => $topic->title,
                'goal_title' => $topic->stage?->goal?->title,
                'completed_at' => $topic->completed_at?->translatedFormat('d M Y'),
            ]);

        return [
            'summary' => [
                'active_goals_count' => $activeGoals->count(),
                'completed_topics_count' => $completedTopics,
                'total_topics_count' => $totalTopics,
                'average_progress' => $averageProgress,
            ],
            'nextTopic' => $nextTopic,
            'activeGoals' => $activeGoals,
            'upcomingTopics' => $upcomingTopics,
            'recentCompletedTopics' => $recentCompletedTopics,
        ];
    }
}
