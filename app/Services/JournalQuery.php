<?php

namespace App\Services;

use App\Models\StudySession;
use App\Models\User;

/**
 * Query timeline Jurnal otomatis (refleksi & entri sesi selesai per tanggal)
 * dengan dukungan pencarian teks dan filter tujuan tanpa N+1.
 */
class JournalQuery
{
    /**
     * @return array<string, mixed> Sesuai kontrak PLAN.md 3.8
     */
    public function fetch(User $user, ?string $search = null, ?int $goalId = null, int $limit = 100): array
    {
        $tz = $user->effectiveTimezone();
        $cleanSearch = trim((string) ($search ?? ''));

        $query = StudySession::query()
            ->where('user_id', $user->id)
            ->where('status', StudySession::STATUS_COMPLETED)
            ->with([
                'task:id,title',
                'goal:id,title',
            ])
            ->orderByDesc('ended_at')
            ->orderByDesc('id');

        if ($goalId !== null && $goalId > 0) {
            $query->where('goal_id', $goalId);
        }

        if ($cleanSearch !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $cleanSearch).'%';
            $query->where(function ($q) use ($like) {
                $q->where('reflection', 'like', $like)
                    ->orWhereHas('task', fn ($tq) => $tq->where('title', 'like', $like))
                    ->orWhereHas('goal', fn ($gq) => $gq->withTrashed()->where('title', 'like', $like));
            });
        }

        $sessions = $query->limit($limit)->get();

        // Kelompokkan berdasarkan tanggal lokal pengguna
        $grouped = [];
        foreach ($sessions as $session) {
            $finishedAt = ($session->ended_at ?? $session->started_at)->copy()->timezone($tz);
            $dateKey = $finishedAt->toDateString();

            if (! isset($grouped[$dateKey])) {
                $grouped[$dateKey] = [
                    'date' => $dateKey,
                    'date_label' => $finishedAt->copy()->locale('id')->translatedFormat('l, d M Y'),
                    'entries' => [],
                ];
            }

            $minutes = $session->active_seconds > 0
                ? max(1, (int) round($session->active_seconds / 60))
                : 0;

            $grouped[$dateKey]['entries'][] = [
                'session_id' => $session->id,
                'goal_id' => $session->goal_id,
                'goal_title' => $session->goal?->title ?? 'Tujuan',
                'task_title' => $session->task?->title ?? 'Sub-tugas',
                'duration_minutes' => $minutes,
                'completed_time' => $finishedAt->format('H:i'),
                'reflection' => $session->reflection,
            ];
        }

        $goals = $user->goals()
            ->orderBy('title')
            ->get(['id', 'title', 'status'])
            ->map(fn ($g) => ['id' => $g->id, 'title' => $g->title, 'status' => $g->status])
            ->values()
            ->all();

        return [
            'search' => $cleanSearch,
            'selected_goal_id' => $goalId,
            'goals' => $goals,
            'days' => array_values($grouped),
        ];
    }
}
