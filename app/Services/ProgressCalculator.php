<?php

namespace App\Services;

use App\Models\Goal;
use App\Models\Stage;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Menghitung progres tujuan/tahap/topik serta menyediakan query hemat N+1
 * untuk Dashboard dan daftar Tujuan.
 */
class ProgressCalculator
{
    /**
     * Hitung ringkasan progres sebuah tujuan dari relasi topics yang sudah dimuat atau query agregat.
     *
     * @return array{total: int, completed: int, percent: int}
     */
    public function forGoal(Goal $goal): array
    {
        if ($goal->relationLoaded('stages')) {
            $topics = $goal->stages->flatMap(fn (Stage $s) => $s->topics);
            $total = $topics->count();
            $completed = $topics->where('status', Topic::STATUS_SELESAI)->count();
        } else {
            $total = $goal->topics()->count();
            $completed = $goal->topics()->where('topics.status', Topic::STATUS_SELESAI)->count();
        }

        $percent = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

        return [
            'total' => $total,
            'completed' => $completed,
            'percent' => $percent,
        ];
    }

    /**
     * Daftar tujuan aktif beserta progres dan topik berikutnya (eager load, tanpa N+1).
     *
     * @return array<int, array<string, mixed>>
     */
    public function activeGoalsForDashboard(User $user): array
    {
        /** @var Collection<int, Goal> $goals */
        $goals = $user->goals()
            ->where('status', Goal::STATUS_AKTIF)
            ->with([
                'stages' => fn ($q) => $q->orderBy('position'),
                'stages.topics' => fn ($q) => $q->orderBy('position'),
            ])
            ->orderByDesc('updated_at')
            ->get();

        return $goals->map(function (Goal $goal): array {
            $allTopics = $goal->stages->flatMap(fn (Stage $s) => $s->topics);
            $total = $allTopics->count();
            $completed = $allTopics->where('status', Topic::STATUS_SELESAI)->count();
            $percent = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

            /** @var Topic|null $nextTopic */
            $nextTopic = $allTopics->first(fn (Topic $t) => $t->status === Topic::STATUS_SEDANG)
                ?? $allTopics->first(fn (Topic $t) => $t->status === Topic::STATUS_BELUM_MULAI);

            return [
                'id' => $goal->id,
                'title' => $goal->title,
                'status' => $goal->status,
                'progress_percent' => $percent,
                'completed_topics_count' => $completed,
                'topics_count' => $total,
                'next_topic' => $nextTopic ? [
                    'id' => $nextTopic->id,
                    'title' => $nextTopic->title,
                ] : null,
            ];
        })->values()->all();
    }

    /**
     * Format daftar tujuan untuk halaman /goals beserta progres (tanpa N+1).
     *
     * @return array<int, array<string, mixed>>
     */
    public function goalsIndexList(User $user, ?string $statusFilter = null): array
    {
        $query = $user->goals()
            ->with([
                'stages' => fn ($q) => $q->orderBy('position'),
                'stages.topics' => fn ($q) => $q->orderBy('position')->with(['tasks:id,topic_id,status,is_done']),
            ])
            ->orderByDesc('updated_at');

        if ($statusFilter && in_array($statusFilter, Goal::STATUSES, true)) {
            $query->where('status', $statusFilter);
        }

        return $query->get()->map(function (Goal $goal): array {
            $allTopics = $goal->stages->flatMap(fn (Stage $s) => $s->topics);
            $total = $allTopics->count();
            $completed = $allTopics->where('status', Topic::STATUS_SELESAI)->count();
            $percent = $total > 0 ? (int) round(($completed / $total) * 100) : 0;
            $hasLocked = $allTopics->contains(fn (Topic $t) => $t->hasLockedItems());

            return [
                'id' => $goal->id,
                'title' => $goal->title,
                'description' => $goal->description,
                'status' => $goal->status,
                'priority' => $goal->priority,
                'target_date' => $goal->target_date?->toDateString(),
                'progress_percent' => $percent,
                'completed_topics_count' => $completed,
                'topics_count' => $total,
                'has_locked_items' => $hasLocked,
            ];
        })->values()->all();
    }

    /**
     * Cek apakah seluruh topik dalam tahap sudah berstatus selesai.
     */
    public function isStageCompleted(Stage $stage): bool
    {
        $topics = $stage->relationLoaded('topics') ? $stage->topics : $stage->topics()->get(['id', 'status']);

        return $topics->isNotEmpty() && $topics->every(fn (Topic $t) => $t->status === Topic::STATUS_SELESAI);
    }

    /**
     * Cek cepat apakah sub-tugas memiliki riwayat sesi tersimpan (untuk UI tombol History).
     */
    public function hasTaskHistory(Task $task): bool
    {
        return $task->studySessions()
            ->whereIn('status', ['paused', 'completed'])
            ->exists();
    }
}
