<?php

namespace Database\Factories;

use App\Models\Goal;
use App\Models\Stage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stage>
 */
class StageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'goal_id' => Goal::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->sentence(),
            'position' => fake()->numberBetween(1, 10),
        ];
    }
}
