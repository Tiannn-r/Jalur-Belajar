<?php

namespace App\Policies;

use App\Models\Stage;
use App\Models\User;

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

    public function delete(User $user, Stage $stage): bool
    {
        return $stage->goal?->user_id === $user->id;
    }
}
