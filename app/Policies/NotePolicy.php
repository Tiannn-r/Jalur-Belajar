<?php

namespace App\Policies;

use App\Models\Note;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class NotePolicy
{
    public function view(User $user, Note $note): bool
    {
        return $note->topic?->stage?->goal?->user_id === $user->id;
    }

    public function update(User $user, Note $note): Response
    {
        if ($note->topic?->stage?->goal?->user_id !== $user->id) {
            return Response::deny('Anda tidak memiliki izin untuk mengubah catatan ini.');
        }

        if ($note->task && $note->task->isLocked()) {
            return Response::deny('Catatan pada sub-tugas yang sudah selesai tidak bisa diubah.');
        }

        return Response::allow();
    }

    public function delete(User $user, Note $note): Response
    {
        if ($note->topic?->stage?->goal?->user_id !== $user->id) {
            return Response::deny('Anda tidak memiliki izin untuk menghapus catatan ini.');
        }

        if ($note->task && $note->task->isLocked()) {
            return Response::deny('Catatan pada sub-tugas yang sudah selesai tidak bisa dihapus.');
        }

        return Response::allow();
    }
}
