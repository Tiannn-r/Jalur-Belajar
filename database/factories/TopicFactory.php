<?php

namespace Database\Factories;

use App\Models\Stage;
use App\Models\Topic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Topic>
 */
class TopicFactory extends Factory
{
    public function definition(): array
    {
        return [
            'stage_id' => Stage::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->sentence(),
            'estimated_hours' => fake()->randomFloat(2, 1, 20),
            'due_date' => now()->addWeeks(2)->toDateString(),
            'difficulty' => fake()->randomElement(['mudah', 'sedang', 'sulit']),
            'status' => Topic::STATUS_BELUM_MULAI,
            'position' => fake()->numberBetween(1, 10),
            'completed_at' => null,
        ];
    }
}
