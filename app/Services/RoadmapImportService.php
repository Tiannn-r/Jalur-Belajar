<?php

namespace App\Services;

use App\Models\Goal;
use App\Models\ImportBatch;
use App\Models\Resource;
use App\Models\Stage;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class RoadmapImportService
{
    public function __construct(
        private readonly TopicTaskService $topicTaskService = new TopicTaskService(),
    ) {}

    /**
     * Simpan hasil pratinjau import dalam satu transaksi database.
     * Topik tanpa sub-tugas otomatis dibuatkan 1 sub-tugas default bernama sama dengan topik.
     *
     * @param array<string, mixed> $parsed
     * @param array<string, mixed> $options
     */
    public function commit(User $user, array $parsed, array $options): ImportBatch
    {
        if (! empty($parsed['errors'])) {
            throw new InvalidArgumentException('Data import masih memiliki kesalahan dan tidak dapat disimpan.');
        }

        if (empty($parsed['items'])) {
            throw new InvalidArgumentException('Tidak ada data roadmap untuk diimpor.');
        }

        $targetMode = $options['target_mode'] ?? 'new';

        return DB::transaction(function () use ($user, $parsed, $options, $targetMode) {
            $createdNewGoal = $targetMode === 'new';

            if ($createdNewGoal) {
                $goal = Goal::create([
                    'user_id' => $user->id,
                    'title' => trim((string) ($options['goal_title'] ?? $parsed['goal_title'] ?: 'Roadmap Impor')),
                    'start_date' => $options['start_date'] ?? now()->toDateString(),
                    'priority' => 'sedang',
                    'status' => Goal::STATUS_AKTIF,
                ]);
                $stagePositionOffset = 0;
            } else {
                $goal = Goal::where('user_id', $user->id)
                    ->findOrFail((int) ($options['target_goal_id'] ?? 0));
                $stagePositionOffset = (int) $goal->stages()->max('position');
            }

            $batch = ImportBatch::create([
                'user_id' => $user->id,
                'goal_id' => $goal->id,
                'source_type' => $parsed['source_type'] ?? 'text',
                'format' => $parsed['format'] ?? 'markdown',
                'created_new_goal' => $createdNewGoal,
                'stages_count' => 0,
                'topics_count' => 0,
                'tasks_count' => 0,
                'warnings_count' => count($parsed['warnings'] ?? []),
                'status' => ImportBatch::STATUS_COMPLETED,
            ]);

            $stagesSaved = 0;
            $topicsSaved = 0;
            $tasksSaved = 0;

            foreach ($parsed['items'] as $stageIdx => $stageData) {
                $stage = Stage::create([
                    'goal_id' => $goal->id,
                    'title' => $stageData['title'],
                    'description' => $stageData['description'] ?? null,
                    'position' => $stagePositionOffset + $stageIdx + 1,
                    'import_batch_id' => $batch->id,
                ]);
                $stagesSaved++;

                foreach (($stageData['topics'] ?? []) as $topicIdx => $topicData) {
                    // Status awal topik impor selalu mengikuti progres sub-tugas (belum mulai)
                    $topic = Topic::create([
                        'stage_id' => $stage->id,
                        'title' => $topicData['title'],
                        'description' => $topicData['description'] ?? null,
                        'estimated_hours' => $topicData['estimated_hours'] ?? null,
                        'due_date' => $topicData['due_date'] ?? null,
                        'status' => Topic::STATUS_BELUM_MULAI,
                        'position' => $topicIdx + 1,
                        'completed_at' => null,
                        'import_batch_id' => $batch->id,
                    ]);
                    $topicsSaved++;

                    $rawTasks = $topicData['tasks'] ?? [];
                    $firstTask = null;

                    if (empty($rawTasks)) {
                        // Aturan A1: topik tanpa sub-tugas otomatis mendapat 1 sub-tugas default bernama sama dengan topik
                        $firstTask = $this->topicTaskService->ensureDefaultTask($topic, $batch->id);
                        if ($firstTask) {
                            $tasksSaved++;
                        }
                    } else {
                        foreach ($rawTasks as $taskIdx => $taskTitle) {
                            $createdTask = Task::create([
                                'topic_id' => $topic->id,
                                'title' => $taskTitle,
                                'status' => Task::STATUS_BELUM,
                                'is_done' => false,
                                'position' => $taskIdx + 1,
                                'import_batch_id' => $batch->id,
                            ]);
                            $firstTask ??= $createdTask;
                            $tasksSaved++;
                        }
                    }

                    if (! empty($topicData['link'])) {
                        Resource::create([
                            'topic_id' => $topic->id,
                            'task_id' => $firstTask?->id,
                            'title' => $topicData['link_title'] ?? 'Sumber Belajar',
                            'type' => 'link',
                            'url' => $topicData['link'],
                            'is_done' => false,
                        ]);
                    }
                }
            }

            $batch->update([
                'stages_count' => $stagesSaved,
                'topics_count' => $topicsSaved,
                'tasks_count' => $tasksSaved,
            ]);

            return $batch->fresh(['goal']);
        });
    }

    /**
     * Urungkan import dalam satu transaksi TANPA menghapus item yang sudah terkunci (selesai).
     *
     * @return array{deleted_tasks: int, deleted_topics: int, deleted_stages: int, skipped_locked_count: int}
     */
    public function undo(ImportBatch $batch): array
    {
        if ($batch->status !== ImportBatch::STATUS_COMPLETED) {
            throw new RuntimeException('Import ini sudah diurungkan sebelumnya.');
        }

        return DB::transaction(function () use ($batch): array {
            $skippedLocked = 0;

            // 1. Hapus hanya sub-tugas dari batch ini yang BELUM terkunci
            $lockedTasksCount = Task::where('import_batch_id', $batch->id)
                ->where(fn ($q) => $q->where('status', Task::STATUS_SELESAI)->orWhere('is_done', true))
                ->count();
            $skippedLocked += $lockedTasksCount;

            $deletedTasks = Task::where('import_batch_id', $batch->id)
                ->where('status', '!=', Task::STATUS_SELESAI)
                ->where('is_done', false)
                ->delete();

            // 2. Hapus hanya topik dari batch ini yang tidak memiliki sub-tugas terkunci
            $deletedTopics = 0;
            $batchTopics = Topic::withTrashed()
                ->where('import_batch_id', $batch->id)
                ->with(['tasks:id,topic_id,status,is_done'])
                ->get();

            foreach ($batchTopics as $topic) {
                if ($topic->hasLockedItems()) {
                    $skippedLocked++;
                    continue;
                }

                $topic->forceDelete();
                $deletedTopics++;
            }

            // 3. Hapus hanya tahap dari batch ini yang tidak punya topik tersisa / item terkunci
            $deletedStages = 0;
            $batchStages = Stage::where('import_batch_id', $batch->id)->get();

            foreach ($batchStages as $stage) {
                if ($stage->hasLockedItems() || $stage->topics()->exists()) {
                    $skippedLocked++;
                    continue;
                }

                $stage->delete();
                $deletedStages++;
            }

            // 4. Jika tujuan dibuat khusus oleh batch ini dan tidak punya tahap tersisa, soft-delete tujuan itu
            if ($batch->created_new_goal && $batch->goal && $batch->goal->stages()->count() === 0) {
                $batch->goal->delete();
            }

            $batch->update(['status' => ImportBatch::STATUS_UNDONE]);

            return [
                'deleted_tasks' => $deletedTasks,
                'deleted_topics' => $deletedTopics,
                'deleted_stages' => $deletedStages,
                'skipped_locked_count' => $skippedLocked,
            ];
        });
    }

    /**
     * Sediakan isi & metadata template contoh untuk diunduh pengguna.
     *
     * @return array{filename: string, mime: string, content: string}
     */
    public function getTemplate(string $format): array
    {
        return match (strtolower($format)) {
            'csv' => [
                'filename' => 'template-roadmap-jalurbelajar.csv',
                'mime' => 'text/csv; charset=UTF-8',
                'content' => "tahap,topik,deskripsi,estimasi_jam,tanggal_target,status,sub_tugas,link\n"
                    ."Tahap 1: Dasar,HTML Semantik,Struktur elemen dasar web,5,2027-01-10,belum mulai,\"Buat halaman profil;Pahami tag form\",https://developer.mozilla.org/en-US/docs/Web/HTML\n"
                    ."Tahap 1: Dasar,CSS Flexbox,Layout responsif mobile-first,8,2027-01-20,belum mulai,Latihan kartu responsif,https://developer.mozilla.org/en-US/docs/Web/CSS\n",
            ],
            'json' => [
                'filename' => 'template-roadmap-jalurbelajar.json',
                'mime' => 'application/json; charset=UTF-8',
                'content' => json_encode([
                    'title' => 'Belajar Pengembangan Web',
                    'stages' => [
                        [
                            'title' => 'Tahap 1: Dasar',
                            'description' => 'Fondasi HTML dan CSS',
                            'topics' => [
                                [
                                    'title' => 'HTML Semantik',
                                    'estimated_hours' => 5,
                                    'status' => 'belum mulai',
                                    'link' => 'https://developer.mozilla.org/en-US/docs/Web/HTML',
                                    'tasks' => ['Latihan struktur halaman', 'Latihan form'],
                                ],
                            ],
                        ],
                    ],
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            ],
            default => [
                'filename' => 'contoh-roadmap-jalurbelajar.md',
                'mime' => 'text/markdown; charset=UTF-8',
                'content' => "# Belajar Web Development\n"
                    ."## Tahap 1: Dasar\n"
                    ."- HTML (10 jam)\n"
                    ."- CSS (15 jam) [Panduan CSS](https://developer.mozilla.org/en-US/docs/Web/CSS)\n"
                    ."  - Latihan layout flexbox\n"
                    ."## Tahap 2: Backend\n"
                    ."- PHP dasar (20 jam)\n",
            ],
        };
    }
}
