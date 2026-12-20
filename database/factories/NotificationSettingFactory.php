<?php

namespace Database\Factories;

use App\Models\NotificationSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationSetting>
 */
class NotificationSettingFactory extends Factory
{
    protected $model = NotificationSetting::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'push_enabled' => false,
            'email_enabled' => true,
            'daily_reminder_time' => '19:00',
            'streak_risk_time' => '21:00',
            'weekly_summary_email' => false,
            'review_reminder_enabled' => false,
        ];
    }
}
