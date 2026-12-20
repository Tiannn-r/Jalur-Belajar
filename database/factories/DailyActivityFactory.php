<?php

namespace Database\Factories;

use App\Models\DailyActivity;
use App\Models\Goal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyActivity>
 */
class DailyActivityFactory extends Factory
{
    protected $model = DailyActivity::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'goal_id' => Goal::factory(),
            'activity_date' => now()->toDateString(),
            'minutes' => fake()->numberBetween(15, 90),
            'tasks_completed' => fake()->numberBetween(1, 3),
            'sessions_count' => fake()->numberBetween(1, 3),
        ];
    }
}
