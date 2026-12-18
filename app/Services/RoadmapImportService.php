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
    /**
     * Simpan hasil pratinjau import dalam satu transaksi database.
     * Jika terjadi kegagalan di tengah proses, seluruh perubahan dibatalkan (rollback).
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
                // Pastikan tujuan yang dipilih benar-benar milik pengguna ini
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
                    $status = $topicData['status'] ?? Topic::STATUS_BELUM_MULAI;
                    $topic = Topic::create([
                        'stage_id' => $stage->id,
                        'title' => $topicData['title'],
                        'description' => $topicData['description'] ?? null,
                        'estimated_hours' => $topicData['estimated_hours'] ?? null,
                        'due_date' => $topicData['due_date'] ?? null,
                        'status' => $status,
                        'position' => $topicIdx + 1,
                        'completed_at' => $status === Topic::STATUS_SELESAI ? now() : null,
                        'import_batch_id' => $batch->id,
                    ]);
                    $topicsSaved++;

                    if (! empty($topicData['link'])) {
                        Resource::create([
                            'topic_id' => $topic->id,
                            'title' => $topicData['link_title'] ?? 'Sumber Belajar',
                            'type' => 'link',
                            'url' => $topicData['link'],
                            'is_done' => false,
                        ]);
                    }

                    foreach (($topicData['tasks'] ?? []) as $taskIdx => $taskTitle) {
                        Task::create([
                            'topic_id' => $topic->id,
                            'title' => $taskTitle,
                            'is_done' => false,
                            'position' => $taskIdx + 1,
                            'import_batch_id' => $batch->id,
                        ]);
                        $tasksSaved++;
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
     * Urungkan import yang sebelumnya berhasil dalam satu transaksi.
     */
    public function undo(ImportBatch $batch): void
    {
        if ($batch->status !== ImportBatch::STATUS_COMPLETED) {
            throw new RuntimeException('Import ini sudah diurungkan sebelumnya.');
        }

        DB::transaction(function () use ($batch) {
            Task::where('import_batch_id', $batch->id)->delete();
            Topic::withTrashed()->where('import_batch_id', $batch->id)->forceDelete();
            Stage::where('import_batch_id', $batch->id)->delete();

            // Jika tujuan dibuat khusus oleh batch ini dan tidak punya tahap lain, soft-delete tujuan tersebut
            if ($batch->created_new_goal && $batch->goal && $batch->goal->stages()->count() === 0) {
                $batch->goal->delete();
            }

            $batch->update(['status' => ImportBatch::STATUS_UNDONE]);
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
