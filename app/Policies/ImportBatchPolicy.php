<?php

namespace App\Policies;

use App\Models\ImportBatch;
use App\Models\User;

class ImportBatchPolicy
{
    public function view(User $user, ImportBatch $importBatch): bool
    {
        return $importBatch->user_id === $user->id;
    }

    public function undo(User $user, ImportBatch $importBatch): bool
    {
        return $importBatch->user_id === $user->id;
    }
}
