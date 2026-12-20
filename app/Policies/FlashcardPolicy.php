<?php

namespace App\Policies;

use App\Models\Flashcard;
use App\Models\User;

class FlashcardPolicy
{
    public function view(User $user, Flashcard $flashcard): bool
    {
        return $flashcard->user_id === $user->id;
    }

    public function update(User $user, Flashcard $flashcard): bool
    {
        return $flashcard->user_id === $user->id;
    }

    public function delete(User $user, Flashcard $flashcard): bool
    {
        return $flashcard->user_id === $user->id;
    }

    public function rate(User $user, Flashcard $flashcard): bool
    {
        return $flashcard->user_id === $user->id;
    }
}
