<?php

namespace App\Policies;

use App\Models\RestDay;
use App\Models\User;

class RestDayPolicy
{
    public function delete(User $user, RestDay $restDay): bool
    {
        return $restDay->user_id === $user->id;
    }
}
