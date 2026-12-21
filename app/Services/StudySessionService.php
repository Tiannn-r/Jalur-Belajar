<?php

namespace App\Services;

use App\Models\Note;
use App\Models\Resource;
use App\Models\StudySession;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Mengelola seluruh siklus hidup sesi Mode Fokus dengan perhitungan durasi di server:
 * - Hanya 1 sesi berjalan (running / on_break) per pengguna pada satu waktu.
 * - Istirahat & Lanjut dicatat terpisah (`paused_seconds`), tidak dihitung waktu belajar.
 * - Heartbeat tiap 30 detik; autopause otomatis bila berhenti heartbeat > 2 menit.
 * - Simpan dan keluar (paused), Keluar tanpa menyimpan (discard + rollback), Selesai (kunci sub-tugas + streak + lencana).
 */
class StudySessionService
{
    public const AUTOPAUSE_STALE_MINUTES = 2;

    public function __construct(
        private readonly ActivityRecorder $activityRecorder,
        private readonly TopicTaskService $topicTaskService,
        private readonly RestDayService $restDayService,
        private readonly StreakQueryService $streakQueryService,
        private readonly BadgeAwarder $badgeAwarder,
    ) {}

    /**
     * Cari sesi yang sedang berjalan (running / on_break) milik pengguna.
     * Bila heartbeat sesi tersebut sudah terhenti melebihi ambang autopause (default 2 menit),
     * otomatis dijeda secara lazy agar timer tidak melonjak di hosting tanpa cron 1 menit.
     */
    public function findActiveSession(User $user): ?StudySession
    {
        $active = StudySession::query()
            ->where('user_id', $user->id)
            ->whereIn('status', StudySession::ACTIVE_STATUSES)
            ->with(['user', 'task.topic', 'topic', 'goal'])
            ->latest('started_at')
            ->first();

        if (! $active) {
            return null;
        }

        $staleMinutes = max(1, (int) config('jalurbelajar.session.autopause_minutes', self::AUTOPAUSE_STALE_MINUTES));
        $lastBeat = $active->last_heartbeat_at ?? $active->started_at;

        if ($lastBeat && $lastBeat->lt(now()->subMinutes($staleMinutes))) {
            $this->autoPauseSingleSession($active);

            return null;
        }

        return $active;
    }

    /**
     * Mulai atau lanjutkan sesi fokus untuk sebuah sub-tugas.
     *
     * @throws DomainException Jika sub-tugas sudah terkunci atau masih ada sesi lain yang berjalan.
     */
    public function start(User $user, Task $task): StudySession
    {
        if ($task->isLocked()) {
            throw new DomainException('Sub-tugas ini sudah selesai dan terkunci.');
        }

        $active = $this->findActiveSession($user);
        if ($active) {
            // Jika sesi yang aktif adalah untuk sub-tugas yang sama, kembalikan saja sesi itu
            if ($active->task_id === $task->id) {
                return $active;
            }

            $activeTitle = $active->task?->title ?? 'sub-tugas lain';
            throw new DomainException(
                "Masih ada sesi belajar berjalan di sub-tugas \"{$activeTitle}\". Simpan atau selesaikan sesi tersebut terlebih dahulu."
            );
        }

        $topic = $task->topic()->with('stage.goal')->firstOrFail();
        $goal = $topic->stage->goal;
        $now = now();

        return DB::transaction(function () use ($user, $goal, $topic, $task, $now): StudySession {
            $previousStatus = $task->status ?: Task::STATUS_BELUM;

            $session = StudySession::create([
                'user_id' => $user->id,
                'goal_id' => $goal->id,
                'topic_id' => $topic->id,
                'task_id' => $task->id,
                'status' => StudySession::STATUS_RUNNING,
                'previous_task_status' => $previousStatus,
                'started_at' => $now,
                'last_heartbeat_at' => $now,
                'paused_seconds' => 0,
                'active_seconds' => 0,
                'is_auto_paused' => false,
            ]);

            // Tandai topik sedang dikerjakan bila sebelumnya masih belum mulai
            if ($topic->status === 'belum mulai') {
                $topic->update(['status' => 'sedang']);
            }

            return $session;
        });
    }

    /**
     * Hitung detik aktif berjalan berdasarkan waktu server (elapsed - total istirahat).
     */
    public function computeActiveSeconds(StudySession $session, ?Carbon $referenceTime = null): int
    {
        if (! $session->isActive()) {
            return (int) $session->active_seconds;
        }

        $now = $referenceTime ?? now();
        $totalPaused = (int) $session->paused_seconds;

        if ($session->status === StudySession::STATUS_ON_BREAK && $session->paused_at) {
            $currentBreak = max(0, (int) $session->paused_at->diffInSeconds($now, false));
            $totalPaused += $currentBreak;
        }

        $elapsed = max(0, (int) $session->started_at->diffInSeconds($now, false));

        return max(0, $elapsed - $totalPaused);
    }

    /**
     * Hitung total detik istirahat berjalan termasuk jeda yang sedang aktif saat ini.
     */
    public function computePausedSeconds(StudySession $session, ?Carbon $referenceTime = null): int
    {
        if (! $session->isActive()) {
            return (int) $session->paused_seconds;
        }

        return $this->finalizePausedSeconds($session, $referenceTime ?? now());
    }

    /**
     * Tekan tombol Istirahat: jeda timer dan catat waktu mulai istirahat di server.
     */
    public function break(StudySession $session): StudySession
    {
        if ($session->status === StudySession::STATUS_ON_BREAK) {
            return $session;
        }

        if ($session->status !== StudySession::STATUS_RUNNING) {
            throw new DomainException('Sesi tidak sedang berjalan sehingga tidak bisa diistirahatkan.');
        }

        $now = now();
        $this->updateSessionPreservingStartedAt($session, [
            'status' => StudySession::STATUS_ON_BREAK,
            'paused_at' => $now,
            'last_heartbeat_at' => $now,
        ]);

        return $session->fresh();
    }

    /**
     * Tekan tombol Lanjut setelah istirahat: akumulasi durasi istirahat ke paused_seconds.
     */
    public function resume(StudySession $session): StudySession
    {
        if ($session->status === StudySession::STATUS_RUNNING) {
            return $session;
        }

        if ($session->status !== StudySession::STATUS_ON_BREAK) {
            throw new DomainException('Sesi tidak sedang dalam kondisi istirahat.');
        }

        $now = now();
        $extraBreak = $session->paused_at
            ? max(0, (int) $session->paused_at->diffInSeconds($now, false))
            : 0;

        $this->updateSessionPreservingStartedAt($session, [
            'status' => StudySession::STATUS_RUNNING,
            'paused_seconds' => (int) $session->paused_seconds + $extraBreak,
            'paused_at' => null,
            'last_heartbeat_at' => $now,
        ]);

        return $session->fresh();
    }

    /**
     * Terima heartbeat berkala dari klien (tiap 30 detik) dan kembalikan durasi aktif server.
     *
     * @return array{session_id: int, status: string, computed_active_seconds: int, paused_seconds: int, last_heartbeat_at: string, server_now: string}
     */
    public function heartbeat(StudySession $session): array
    {
        if (! $session->isActive()) {
            throw new DomainException('Sesi ini sudah tidak aktif.');
        }

        $now = now();
        $this->updateSessionPreservingStartedAt($session, [
            'last_heartbeat_at' => $now,
        ]);

        return [
            'session_id' => $session->id,
            'status' => $session->status,
            'computed_active_seconds' => $this->computeActiveSeconds($session, $now),
            'paused_seconds' => $this->computePausedSeconds($session, $now),
            'last_heartbeat_at' => $now->toIso8601String(),
            'server_now' => $now->toIso8601String(),
        ];
    }

    /**
     * Modal keluar → Simpan dan keluar: simpan waktu sesi, ubah sesi ke paused & task ke dijeda.
     */
    public function saveAndExit(StudySession $session): StudySession
    {
        if (! $session->isActive()) {
            throw new DomainException('Sesi ini sudah tidak aktif.');
        }

        return DB::transaction(function () use ($session): StudySession {
            $now = now();
            $totalPaused = $this->finalizePausedSeconds($session, $now);
            $activeSeconds = $this->computeActiveSeconds($session, $now);

            $this->updateSessionPreservingStartedAt($session, [
                'status' => StudySession::STATUS_PAUSED,
                'ended_at' => $now,
                'last_heartbeat_at' => $now,
                'paused_at' => null,
                'paused_seconds' => $totalPaused,
                'active_seconds' => $activeSeconds,
                'is_auto_paused' => false,
            ]);

            $task = $session->task()->firstOrFail();
            if (! $task->isLocked()) {
                $task->update(['status' => Task::STATUS_DIJEDA]);
                $this->topicTaskService->syncTopicCompletion($task->topic);
            }

            $user = $session->user()->firstOrFail();
            $localDate = $now->copy()->timezone($user->effectiveTimezone())->toDateString();
            $this->activityRecorder->recalculateForDate($user, $session->goal_id, $localDate);

            return $session->fresh();
        });
    }

    /**
     * Modal keluar → Keluar tanpa menyimpan:
     * Buang waktu sesi ini beserta catatan & sumber baru di sesi ini, kembalikan status sub-tugas ke semula.
     */
    public function discardAndExit(StudySession $session): StudySession
    {
        if (! $session->isActive()) {
            throw new DomainException('Sesi ini sudah tidak aktif.');
        }

        return DB::transaction(function () use ($session): StudySession {
            // Hapus catatan & sumber belajar yang dibuat khusus pada sesi ini
            Note::where('study_session_id', $session->id)->delete();
            Resource::where('study_session_id', $session->id)->delete();

            $this->updateSessionPreservingStartedAt($session, [
                'status' => StudySession::STATUS_DISCARDED,
                'ended_at' => now(),
                'paused_at' => null,
                'active_seconds' => 0,
            ]);

            $task = $session->task()->firstOrFail();
            if (! $task->isLocked()) {
                $restoredStatus = in_array($session->previous_task_status, [Task::STATUS_BELUM, Task::STATUS_DIJEDA], true)
                    ? $session->previous_task_status
                    : Task::STATUS_BELUM;
                $task->update(['status' => $restoredStatus]);
                $this->topicTaskService->syncTopicCompletion($task->topic);
            }

            return $session->fresh();
        });
    }

    /**
     * Tombol Selesai: kunci sub-tugas permanen, catat durasi server, auto-complete topik,
     * konversi hari istirahat jika perlu, perbarui aktivitas & streak, berikan lencana baru.
     *
     * @return array<string, mixed> Sesuai kontrak JSON POST /sessions/{session}/finish di PLAN.md
     */
    public function finish(StudySession $session): array
    {
        if (! $session->isActive()) {
            throw new DomainException('Sesi ini sudah tidak aktif.');
        }

        $user = $session->user()->firstOrFail();
        $tz = $user->effectiveTimezone();
        $now = now();
        $localDate = $now->copy()->timezone($tz)->toDateString();

        // Cek apakah hari ini sudah menyala SEBELUM sub-tugas ini selesai (untuk animasi streak menyala)
        $streakBefore = $this->streakQueryService->forUser($user);
        $wasLitToday = (bool) $streakBefore['is_lit_today'];

        $finishedSession = DB::transaction(function () use ($session, $user, $now, $localDate): StudySession {
            $totalPaused = $this->finalizePausedSeconds($session, $now);
            $activeSeconds = $this->computeActiveSeconds($session, $now);

            $this->updateSessionPreservingStartedAt($session, [
                'status' => StudySession::STATUS_COMPLETED,
                'ended_at' => $now,
                'last_heartbeat_at' => $now,
                'paused_at' => null,
                'paused_seconds' => $totalPaused,
                'active_seconds' => $activeSeconds,
                'is_auto_paused' => false,
            ]);

            // Kunci sub-tugas secara permanen
            $task = $session->task()->with('topic')->firstOrFail();
            $task->update([
                'status' => Task::STATUS_SELESAI,
                'is_done' => true,
                'completed_at' => $now,
            ]);

            // Auto-complete topik bila seluruh sub-tugasnya selesai
            $this->topicTaskService->syncTopicCompletion($task->topic);

            // Jika hari ini ditandai hari istirahat, konversi menjadi hari menyala (kuota kembali)
            $this->restDayService->convertIfRestDay($user, $localDate);

            // Hitung ulang daily_activities pada tanggal lokal pengguna
            $this->activityRecorder->recalculateForDate($user, $session->goal_id, $localDate);

            return $session->fresh();
        });

        $streakAfter = $this->streakQueryService->forUser($user);
        $newBadges = $this->badgeAwarder->awardForStreak($user, (int) $streakAfter['current']);

        $totalTaskSeconds = (int) StudySession::query()
            ->where('task_id', $finishedSession->task_id)
            ->whereIn('status', [StudySession::STATUS_PAUSED, StudySession::STATUS_COMPLETED])
            ->sum('active_seconds');

        return [
            'session_id' => $finishedSession->id,
            'active_seconds' => (int) $finishedSession->active_seconds,
            'paused_seconds' => (int) $finishedSession->paused_seconds,
            'total_task_seconds' => $totalTaskSeconds,
            'streak_lit_now' => ! $wasLitToday && (bool) $streakAfter['is_lit_today'],
            'streak' => [
                'current' => $streakAfter['current'],
                'longest' => $streakAfter['longest'],
                'pet' => [
                    'stage' => $streakAfter['pet']['stage'],
                    'mood' => $streakAfter['pet']['mood'],
                    'label' => $streakAfter['pet']['label'],
                ],
            ],
            'new_badges' => $newBadges,
        ];
    }

    /**
     * Simpan refleksi opsional setelah sesi selesai.
     */
    public function saveReflection(StudySession $session, ?string $reflection): StudySession
    {
        if ($session->status !== StudySession::STATUS_COMPLETED) {
            throw new DomainException('Refleksi hanya dapat disimpan pada sesi yang sudah selesai.');
        }

        $trimmed = $reflection !== null ? trim($reflection) : null;
        $this->updateSessionPreservingStartedAt($session, [
            'reflection' => $trimmed === '' ? null : $trimmed,
        ]);

        return $session->fresh();
    }

    /**
     * Opsi Buang progres pada sub-tugas berstatus dijeda (mis. setelah autopause / simpan sementara).
     * Membuang sesi dijeda terakhir beserta catatan & sumber sesi itu.
     */
    public function discardProgress(User $user, Task $task): void
    {
        if ($task->isLocked()) {
            throw new DomainException('Sub-tugas yang sudah selesai terkunci dan progresnya tidak bisa dibuang.');
        }

        if ($task->status !== Task::STATUS_DIJEDA) {
            throw new DomainException('Hanya sub-tugas berstatus dijeda yang progresnya bisa dibuang.');
        }

        DB::transaction(function () use ($user, $task): void {
            /** @var StudySession|null $latestPaused */
            $latestPaused = StudySession::query()
                ->where('user_id', $user->id)
                ->where('task_id', $task->id)
                ->where('status', StudySession::STATUS_PAUSED)
                ->latest('ended_at')
                ->latest('id')
                ->first();

            if (! $latestPaused) {
                $task->update(['status' => Task::STATUS_BELUM]);
                $this->topicTaskService->syncTopicCompletion($task->topic);

                return;
            }

            $affectedDate = ($latestPaused->ended_at ?? $latestPaused->started_at)
                ->copy()
                ->timezone($user->effectiveTimezone())
                ->toDateString();

            Note::where('study_session_id', $latestPaused->id)->delete();
            Resource::where('study_session_id', $latestPaused->id)->delete();

            $this->updateSessionPreservingStartedAt($latestPaused, [
                'status' => StudySession::STATUS_DISCARDED,
                'active_seconds' => 0,
            ]);

            // Cek apakah masih ada sesi tersimpan lain untuk sub-tugas ini
            $hasRemainingSaved = StudySession::query()
                ->where('task_id', $task->id)
                ->where('status', StudySession::STATUS_PAUSED)
                ->exists();

            $task->update([
                'status' => $hasRemainingSaved ? Task::STATUS_DIJEDA : Task::STATUS_BELUM,
            ]);

            $this->topicTaskService->syncTopicCompletion($task->topic);
            $this->activityRecorder->recalculateForDate($user, $latestPaused->goal_id, $affectedDate);
        });
    }

    /**
     * Dipanggil perintah terjadwal `sessions:autopause` tiap menit.
     * Menjeda otomatis sesi aktif yang heartbeat-nya terhenti lebih dari 2 menit,
     * disimpan tepat sampai waktu heartbeat terakhir.
     *
     * @return int Jumlah sesi yang dijeda otomatis.
     */
    public function autoPauseStaleSessions(): int
    {
        // Ambil ambang menit autopause dari config/jalurbelajar.php (default 2 menit)
        $staleMinutes = max(1, (int) config('jalurbelajar.session.autopause_minutes', self::AUTOPAUSE_STALE_MINUTES));
        $cutoff = now()->subMinutes($staleMinutes);

        $staleSessions = StudySession::query()
            ->whereIn('status', StudySession::ACTIVE_STATUSES)
            ->where(function ($q) use ($cutoff) {
                $q->where('last_heartbeat_at', '<', $cutoff)
                    ->orWhere(function ($q2) use ($cutoff) {
                        $q2->whereNull('last_heartbeat_at')
                            ->where('started_at', '<', $cutoff);
                    });
            })
            ->with(['user', 'task.topic'])
            ->get();

        $count = 0;

        foreach ($staleSessions as $session) {
            $this->autoPauseSingleSession($session);
            $count++;
        }

        return $count;
    }

    private function autoPauseSingleSession(StudySession $session): void
    {
        DB::transaction(function () use ($session): void {
            $effectiveEnd = $session->last_heartbeat_at ?? $session->started_at;
            $totalPaused = $this->finalizePausedSeconds($session, $effectiveEnd);
            $activeSeconds = $this->computeActiveSeconds($session, $effectiveEnd);

            $this->updateSessionPreservingStartedAt($session, [
                'status' => StudySession::STATUS_PAUSED,
                'ended_at' => $effectiveEnd,
                'paused_at' => null,
                'paused_seconds' => $totalPaused,
                'active_seconds' => $activeSeconds,
                'is_auto_paused' => true,
            ]);

            if ($session->task && ! $session->task->isLocked()) {
                $session->task->update(['status' => Task::STATUS_DIJEDA]);
                if ($session->task->topic) {
                    $this->topicTaskService->syncTopicCompletion($session->task->topic);
                }
            }

            if ($session->user) {
                $localDate = $effectiveEnd->copy()
                    ->timezone($session->user->effectiveTimezone())
                    ->toDateString();
                $this->activityRecorder->recalculateForDate($session->user, $session->goal_id, $localDate);
            }
        });
    }

    /**
     * Selalu kirim `started_at` secara eksplisit di klausa SQL UPDATE agar kolom TIMESTAMP
     * di MariaDB/MySQL yang sempat memiliki `ON UPDATE current_timestamp()` tidak pernah menimpa `started_at`.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function updateSessionPreservingStartedAt(StudySession $session, array $attributes): void
    {
        $startedAt = $session->getRawOriginal('started_at')
            ?? $session->started_at?->format('Y-m-d H:i:s');

        $payload = array_merge($attributes, [
            'started_at' => $startedAt,
            'updated_at' => now()->format('Y-m-d H:i:s'),
        ]);

        foreach ($payload as $key => $value) {
            if ($value instanceof \DateTimeInterface) {
                $payload[$key] = $value->format('Y-m-d H:i:s');
            } elseif (is_bool($value)) {
                $payload[$key] = $value ? 1 : 0;
            }
        }

        DB::table('study_sessions')
            ->where('id', $session->id)
            ->update($payload);
    }

    private function finalizePausedSeconds(StudySession $session, Carbon $endTime): int
    {
        $totalPaused = (int) $session->paused_seconds;

        if ($session->status === StudySession::STATUS_ON_BREAK && $session->paused_at) {
            $totalPaused += max(0, (int) $session->paused_at->diffInSeconds($endTime, false));
        }

        return $totalPaused;
    }
}
