<?php

namespace App\Services;

use App\Models\Flashcard;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use InvalidArgumentException;

/**
 * Layanan Ulasan (Flashcard) dengan jadwal ulang interval sederhana: 1, 3, 7, 14, 30 hari.
 * Ulasan TIDAK menyentuh `daily_activities` dan TIDAK menyalakan streak.
 */
class FlashcardService
{
    /** @var array<int, int> */
    public const INTERVALS = [1, 3, 7, 14, 30];

    /**
     * Ambil daftar interval jadwal ulang kartu dari config/jalurbelajar.php.
     *
     * @return array<int, int>
     */
    public function intervals(): array
    {
        $configured = config('jalurbelajar.flashcards.intervals', self::INTERVALS);

        return is_array($configured) && $configured !== []
            ? array_values(array_map('intval', $configured))
            : self::INTERVALS;
    }

    public const RATING_LUPA = 'lupa';
    public const RATING_SULIT = 'sulit';
    public const RATING_BAIK = 'baik';
    public const RATING_MUDAH = 'mudah';

    /**
     * Buat kartu ulasan baru (dari Mode Fokus atau dari catatan).
     *
     * @param array<string, mixed> $data
     */
    public function create(User $user, array $data): Flashcard
    {
        $tz = $user->effectiveTimezone();
        $today = Carbon::now($tz)->toDateString();

        $goalId = $data['goal_id'] ?? null;
        $topicId = $data['topic_id'] ?? null;
        $taskId = $data['task_id'] ?? null;

        // Lengkapi relasi topic_id dan goal_id otomatis bila dibuat dari Mode Fokus (task_id)
        if ($taskId && (! $topicId || ! $goalId)) {
            $task = Task::with('topic.stage.goal')->find($taskId);
            if ($task && $task->topic?->stage?->goal?->user_id === $user->id) {
                $topicId ??= $task->topic_id;
                $goalId ??= $task->topic->stage->goal_id;
            }
        }

        return Flashcard::create([
            'user_id' => $user->id,
            'goal_id' => $goalId,
            'topic_id' => $topicId,
            'task_id' => $taskId,
            'note_id' => $data['note_id'] ?? null,
            'question' => trim((string) $data['question']),
            'answer' => trim((string) $data['answer']),
            'interval_days' => self::INTERVALS[0],
            'next_review_at' => $today,
            'last_reviewed_at' => null,
            'reviews_count' => 0,
        ]);
    }

    /**
     * Hitung interval hari berikutnya sesuai penilaian pengguna.
     */
    public function nextIntervalDays(int $currentInterval, string $rating, int $reviewsCount = 0): int
    {
        $intervals = $this->intervals();
        $currentIndex = array_search($currentInterval, $intervals, true);
        if ($currentIndex === false) {
            $currentIndex = 0;
        }
        $maxIndex = count($intervals) - 1;

        return match ($rating) {
            self::RATING_LUPA => $intervals[0],
            self::RATING_SULIT => $intervals[$currentIndex],
            self::RATING_BAIK => $reviewsCount === 0
                ? $intervals[min(1, $maxIndex)]
                : $intervals[min($currentIndex + 1, $maxIndex)],
            self::RATING_MUDAH => $intervals[min($currentIndex + 2, $maxIndex)],
            default => throw new InvalidArgumentException("Penilaian ulasan tidak valid: {$rating}"),
        };
    }

    /**
     * Catat hasil ulasan kartu dan jadwalkan ulang `next_review_at` sesuai zona waktu user.
     */
    public function rate(User $user, Flashcard $card, string $rating): Flashcard
    {
        $tz = $user->effectiveTimezone();
        $today = Carbon::now($tz)->startOfDay();

        $nextInterval = $this->nextIntervalDays(
            (int) $card->interval_days,
            $rating,
            (int) $card->reviews_count
        );

        $card->update([
            'interval_days' => $nextInterval,
            'next_review_at' => $today->copy()->addDays($nextInterval)->toDateString(),
            'last_reviewed_at' => now(),
            'reviews_count' => (int) $card->reviews_count + 1,
        ]);

        return $card->fresh();
    }

    /**
     * Antrean ulasan jatuh tempo hari ini beserta jumlah yang sudah diulas hari ini (tanpa N+1).
     *
     * @return array<string, mixed> Sesuai kontrak PLAN.md 3.8
     */
    public function dueQueueForUser(User $user): array
    {
        $tz = $user->effectiveTimezone();
        $appTz = config('app.timezone', 'Asia/Jakarta');
        $todayLocal = Carbon::now($tz)->startOfDay();
        $todayStr = $todayLocal->toDateString();

        $dayStartDb = $todayLocal->copy()->timezone($appTz);
        $dayEndDb = $todayLocal->copy()->endOfDay()->timezone($appTz);

        $dueCards = Flashcard::query()
            ->where('user_id', $user->id)
            ->whereDate('next_review_at', '<=', $todayStr)
            ->with(['topic:id,title'])
            ->orderBy('next_review_at')
            ->orderBy('id')
            ->get();

        $completedToday = Flashcard::query()
            ->where('user_id', $user->id)
            ->whereBetween('last_reviewed_at', [$dayStartDb, $dayEndDb])
            ->count();

        $cards = $dueCards->map(fn (Flashcard $c) => [
            'id' => $c->id,
            'question' => $c->question,
            'answer' => $c->answer,
            'topic_title' => $c->topic?->title ?? 'Umum',
            'interval_days' => (int) $c->interval_days,
            'next_review_at' => $c->next_review_at?->copy()->locale('id')->translatedFormat('d M Y') ?? $todayStr,
        ])->values()->all();

        return [
            'due_count' => count($cards),
            'completed_today' => $completedToday,
            'cards' => $cards,
        ];
    }

    /**
     * Hitung jumlah kartu jatuh tempo hari ini (untuk pengingat ulasan opsional).
     */
    public function dueCountForUser(User $user): int
    {
        $todayStr = Carbon::now($user->effectiveTimezone())->toDateString();

        return Flashcard::query()
            ->where('user_id', $user->id)
            ->whereDate('next_review_at', '<=', $todayStr)
            ->count();
    }
}
