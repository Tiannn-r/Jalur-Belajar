<?php

namespace App\Policies;

use App\Models\StudySession;
use App\Models\User;

class StudySessionPolicy
{
    public function view(User $user, StudySession $session): bool
    {
        return $session->user_id === $user->id;
    }

    public function update(User $user, StudySession $session): bool
    {
        return $session->user_id === $user->id;
    }
}
