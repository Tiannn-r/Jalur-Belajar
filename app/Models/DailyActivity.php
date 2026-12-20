<?php

namespace App\Models;

use Database\Factories\DailyActivityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyActivity extends Model
{
    /** @use HasFactory<DailyActivityFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'goal_id',
        'activity_date',
        'minutes',
        'tasks_completed',
        'sessions_count',
    ];

    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'minutes' => 'integer',
            'tasks_completed' => 'integer',
            'sessions_count' => 'integer',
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
