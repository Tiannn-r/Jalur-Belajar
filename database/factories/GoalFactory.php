<?php

namespace Database\Factories;

use App\Models\Goal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Goal>
 */
class GoalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'motivation' => fake()->sentence(),
            'start_level' => 'Pemula',
            'target_level' => 'Menengah',
            'start_date' => now()->toDateString(),
            'target_date' => now()->addMonths(3)->toDateString(),
            'priority' => fake()->randomElement(['rendah', 'sedang', 'tinggi']),
            'status' => Goal::STATUS_AKTIF,
        ];
    }
}
