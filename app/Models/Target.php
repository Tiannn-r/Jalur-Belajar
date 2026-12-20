<?php

namespace App\Models;

use Database\Factories\TargetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Target extends Model
{
    /** @use HasFactory<TargetFactory> */
    use HasFactory;

    public const PERIOD_DAILY = 'daily';
    public const PERIOD_WEEKLY = 'weekly';
    public const PERIOD_MONTHLY = 'monthly';
    public const PERIOD_YEARLY = 'yearly';

    public const PERIODS = [
        self::PERIOD_DAILY,
        self::PERIOD_WEEKLY,
        self::PERIOD_MONTHLY,
        self::PERIOD_YEARLY,
    ];

    public const METRIC_MINUTES = 'minutes';
    public const METRIC_TASKS = 'tasks';

    public const METRICS = [
        self::METRIC_MINUTES,
        self::METRIC_TASKS,
    ];

    protected $fillable = [
        'user_id',
        'goal_id',
        'title',
        'period_type',
        'metric_type',
        'target_value',
        'is_recurring',
        'period_start',
        'period_end',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'target_value' => 'integer',
            'is_recurring' => 'boolean',
            'period_start' => 'date',
            'period_end' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class)->withTrashed();
    }
}
