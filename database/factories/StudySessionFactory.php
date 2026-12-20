<?php

namespace Database\Factories;

use App\Models\Goal;
use App\Models\StudySession;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudySession>
 */
class StudySessionFactory extends Factory
{
    protected $model = StudySession::class;

    public function definition(): array
    {
        $startedAt = now()->subMinutes(40);

        return [
            'user_id' => User::factory(),
            'goal_id' => Goal::factory(),
            'topic_id' => Topic::factory(),
            'task_id' => Task::factory(),
            'status' => StudySession::STATUS_COMPLETED,
            'previous_task_status' => Task::STATUS_BELUM,
            'started_at' => $startedAt,
            'ended_at' => $startedAt->copy()->addMinutes(30),
            'last_heartbeat_at' => $startedAt->copy()->addMinutes(30),
            'paused_at' => null,
            'paused_seconds' => 300,
            'active_seconds' => 1500,
            'is_auto_paused' => false,
            'reflection' => null,
        ];
    }
}
