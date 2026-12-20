<?php

namespace App\Policies;

use App\Models\Resource;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ResourcePolicy
{
    public function update(User $user, Resource $resource): Response
    {
        if ($resource->topic?->stage?->goal?->user_id !== $user->id) {
            return Response::deny('Anda tidak memiliki izin untuk mengubah sumber belajar ini.');
        }

        if ($resource->task && $resource->task->isLocked()) {
            return Response::deny('Sumber belajar pada sub-tugas yang sudah selesai tidak bisa diubah.');
        }

        return Response::allow();
    }

    public function delete(User $user, Resource $resource): Response
    {
        if ($resource->topic?->stage?->goal?->user_id !== $user->id) {
            return Response::deny('Anda tidak memiliki izin untuk menghapus sumber belajar ini.');
        }

        if ($resource->task && $resource->task->isLocked()) {
            return Response::deny('Sumber belajar pada sub-tugas yang sudah selesai tidak bisa dihapus.');
        }

        return Response::allow();
    }
}
