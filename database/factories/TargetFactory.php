<?php

namespace Database\Factories;

use App\Models\Target;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Target>
 */
class TargetFactory extends Factory
{
    protected $model = Target::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'goal_id' => null,
            'title' => 'Target Belajar Rutin',
            'period_type' => Target::PERIOD_WEEKLY,
            'metric_type' => Target::METRIC_MINUTES,
            'target_value' => 180,
            'is_recurring' => true,
            'period_start' => null,
            'period_end' => null,
            'is_active' => true,
        ];
    }
}
