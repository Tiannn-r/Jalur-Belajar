<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TaskPolicy
{
    public function view(User $user, Task $task): bool
    {
        return $task->topic?->stage?->goal?->user_id === $user->id;
    }

    public function update(User $user, Task $task): Response
    {
        if ($task->topic?->stage?->goal?->user_id !== $user->id) {
            return Response::deny('Anda tidak memiliki izin untuk mengubah sub-tugas ini.');
        }

        if ($task->isLocked()) {
            return Response::deny('Sub-tugas yang sudah selesai bersifat terkunci dan tidak bisa diubah.');
        }

        return Response::allow();
    }

    public function delete(User $user, Task $task): Response
    {
        if ($task->topic?->stage?->goal?->user_id !== $user->id) {
            return Response::deny('Anda tidak memiliki izin untuk menghapus sub-tugas ini.');
        }

        if ($task->isLocked()) {
            return Response::deny('Sub-tugas yang sudah selesai bersifat terkunci dan tidak bisa dihapus.');
        }

        return Response::allow();
    }

    public function reorder(User $user, Task $task): Response
    {
        if ($task->topic?->stage?->goal?->user_id !== $user->id) {
            return Response::deny('Anda tidak memiliki izin untuk memindahkan sub-tugas ini.');
        }

        if ($task->isLocked()) {
            return Response::deny('Sub-tugas yang sudah selesai bersifat terkunci dan tidak bisa dipindahkan.');
        }

        return Response::allow();
    }

    public function focus(User $user, Task $task): Response
    {
        if ($task->topic?->stage?->goal?->user_id !== $user->id) {
            return Response::deny('Anda tidak memiliki izin untuk mengakses Mode Fokus sub-tugas ini.');
        }

        if ($task->isLocked()) {
            return Response::deny('Sub-tugas ini sudah selesai dan terkunci.');
        }

        return Response::allow();
    }
}
