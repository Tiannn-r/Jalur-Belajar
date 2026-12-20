<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\Topic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'topic_id' => Topic::factory(),
            'title' => fake()->sentence(4),
            'status' => Task::STATUS_BELUM,
            'is_done' => false,
            'position' => fake()->numberBetween(1, 10),
            'completed_at' => null,
        ];
    }
}
