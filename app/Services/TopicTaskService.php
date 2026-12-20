<?php

namespace App\Services;

use App\Models\Task;
use App\Models\Topic;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Mengelola aturan struktur Topik & Sub-tugas:
 * - Topik baru tanpa sub-tugas otomatis dibuatkan 1 sub-tugas default bernama sama dengan topik.
 * - Topik otomatis selesai jika seluruh sub-tugasnya selesai.
 * - Pengurutan ulang sub-tugas menolak item yang sudah terkunci.
 */
class TopicTaskService
{
    /**
     * Pastikan topik memiliki minimal satu sub-tugas default.
     */
    public function ensureDefaultTask(Topic $topic, ?int $importBatchId = null): ?Task
    {
        if ($topic->tasks()->exists()) {
            return null;
        }

        return Task::create([
            'topic_id' => $topic->id,
            'title' => $topic->title,
            'status' => Task::STATUS_BELUM,
            'is_done' => false,
            'position' => 1,
            'import_batch_id' => $importBatchId,
        ]);
    }

    /**
     * Evaluasi ulang status topik berdasarkan status seluruh sub-tugasnya.
     * - Semua selesai => topik otomatis `selesai`.
     * - Ada yang selesai atau dijeda => topik `sedang`.
     * - Semua belum => topik `belum mulai`.
     */
    public function syncTopicCompletion(Topic $topic): Topic
    {
        $tasks = $topic->tasks()->get(['id', 'status', 'is_done']);

        if ($tasks->isEmpty()) {
            return $topic;
        }

        $total = $tasks->count();
        $doneCount = $tasks->filter(fn (Task $t) => $t->isLocked())->count();
        $pausedCount = $tasks->where('status', Task::STATUS_DIJEDA)->count();

        if ($doneCount === $total) {
            $topic->update([
                'status' => Topic::STATUS_SELESAI,
                'completed_at' => $topic->completed_at ?? now(),
            ]);
        } elseif ($doneCount > 0 || $pausedCount > 0) {
            $topic->update([
                'status' => Topic::STATUS_SEDANG,
                'completed_at' => null,
            ]);
        } else {
            $topic->update([
                'status' => Topic::STATUS_BELUM_MULAI,
                'completed_at' => null,
            ]);
        }

        return $topic->fresh();
    }

    /**
     * Geser posisi sub-tugas naik/turun (ditolak jika salah satu sub-tugas sudah terkunci).
     */
    public function reorderTask(Topic $topic, Task $task, string $direction): void
    {
        if ($task->topic_id !== $topic->id) {
            throw new DomainException('Sub-tugas tidak termasuk dalam topik ini.');
        }

        if ($task->isLocked()) {
            throw new DomainException('Sub-tugas yang sudah selesai bersifat terkunci dan tidak bisa dipindahkan.');
        }

        $tasks = $topic->tasks()->orderBy('position')->orderBy('id')->get()->values();
        $index = $tasks->search(fn (Task $item) => $item->id === $task->id);
        if ($index === false) {
            return;
        }

        $targetIndex = $direction === 'up' ? $index - 1 : $index + 1;
        if ($targetIndex < 0 || $targetIndex >= $tasks->count()) {
            return;
        }

        /** @var Task $neighbor */
        $neighbor = $tasks[$targetIndex];
        if ($neighbor->isLocked()) {
            throw new DomainException('Tidak bisa menukar posisi dengan sub-tugas yang sudah selesai dan terkunci.');
        }

        DB::transaction(function () use ($tasks, $index, $targetIndex): void {
            $ordered = $tasks->all();
            [$ordered[$index], $ordered[$targetIndex]] = [$ordered[$targetIndex], $ordered[$index]];

            foreach ($ordered as $pos => $item) {
                $item->update(['position' => $pos + 1]);
            }
        });
    }
}
