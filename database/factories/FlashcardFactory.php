<?php

namespace Database\Factories;

use App\Models\Flashcard;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Flashcard>
 */
class FlashcardFactory extends Factory
{
    protected $model = Flashcard::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'goal_id' => null,
            'topic_id' => null,
            'task_id' => null,
            'note_id' => null,
            'question' => fake()->sentence(8).'?',
            'answer' => fake()->sentence(12),
            'interval_days' => 1,
            'next_review_at' => now()->toDateString(),
            'last_reviewed_at' => null,
            'reviews_count' => 0,
        ];
    }
}
