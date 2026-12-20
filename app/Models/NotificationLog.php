<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationLog extends Model
{
    public const TYPE_DAILY_REMINDER = 'daily_reminder';
    public const TYPE_STREAK_RISK = 'streak_risk';
    public const TYPE_WEEKLY_SUMMARY = 'weekly_summary';
    public const TYPE_REVIEW_REMINDER = 'review_reminder';

    public const CHANNEL_PUSH = 'push';
    public const CHANNEL_EMAIL = 'email';

    protected $fillable = [
        'user_id',
        'type',
        'channel',
        'log_date',
        'sent_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'log_date' => 'date',
            'sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
