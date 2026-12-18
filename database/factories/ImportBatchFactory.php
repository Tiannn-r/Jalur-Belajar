<?php

namespace Database\Factories;

use App\Models\Goal;
use App\Models\ImportBatch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImportBatch>
 */
class ImportBatchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'goal_id' => Goal::factory(),
            'source_type' => 'text',
            'format' => 'markdown',
            'created_new_goal' => true,
            'stages_count' => 1,
            'topics_count' => 2,
            'tasks_count' => 1,
            'warnings_count' => 0,
            'status' => ImportBatch::STATUS_COMPLETED,
        ];
    }
}
