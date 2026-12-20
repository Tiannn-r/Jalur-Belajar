<?php

namespace App\Policies;

use App\Models\Topic;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TopicPolicy
{
    public function view(User $user, Topic $topic): bool
    {
        return $topic->stage?->goal?->user_id === $user->id;
    }

    public function update(User $user, Topic $topic): bool
    {
        return $topic->stage?->goal?->user_id === $user->id;
    }

    public function delete(User $user, Topic $topic): Response
    {
        if ($topic->stage?->goal?->user_id !== $user->id) {
            return Response::deny('Anda tidak memiliki izin untuk menghapus topik ini.');
        }

        if ($topic->hasLockedItems()) {
            return Response::deny('Topik ini tidak bisa dihapus karena memuat sub-tugas yang sudah selesai.');
        }

        return Response::allow();
    }
}
