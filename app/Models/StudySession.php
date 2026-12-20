<?php

namespace App\Models;

use Database\Factories\StudySessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudySession extends Model
{
    /** @use HasFactory<StudySessionFactory> */
    use HasFactory;

    public const STATUS_RUNNING = 'running';
    public const STATUS_ON_BREAK = 'on_break';
    public const STATUS_PAUSED = 'paused';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_DISCARDED = 'discarded';

    public const ACTIVE_STATUSES = [
        self::STATUS_RUNNING,
        self::STATUS_ON_BREAK,
    ];

    protected $fillable = [
        'user_id',
        'goal_id',
        'topic_id',
        'task_id',
        'status',
        'previous_task_status',
        'started_at',
        'ended_at',
        'last_heartbeat_at',
        'paused_at',
        'paused_seconds',
        'active_seconds',
        'is_auto_paused',
        'reflection',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'last_heartbeat_at' => 'datetime',
            'paused_at' => 'datetime',
            'paused_seconds' => 'integer',
            'active_seconds' => 'integer',
            'is_auto_paused' => 'boolean',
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

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class)->withTrashed();
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function resources(): HasMany
    {
        return $this->hasMany(Resource::class, 'study_session_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class, 'study_session_id');
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }
}
