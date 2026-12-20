<?php

namespace App\Policies;

use App\Models\Stage;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class StagePolicy
{
    public function view(User $user, Stage $stage): bool
    {
        return $stage->goal?->user_id === $user->id;
    }

    public function update(User $user, Stage $stage): bool
    {
        return $stage->goal?->user_id === $user->id;
    }

    public function delete(User $user, Stage $stage): Response
    {
        if ($stage->goal?->user_id !== $user->id) {
            return Response::deny('Anda tidak memiliki izin untuk menghapus tahap ini.');
        }

        if ($stage->hasLockedItems()) {
            return Response::deny('Tahap ini tidak bisa dihapus karena memuat sub-tugas yang sudah selesai.');
        }

        return Response::allow();
    }
}
