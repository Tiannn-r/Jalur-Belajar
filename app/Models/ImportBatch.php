<?php

namespace App\Models;

use Database\Factories\ImportBatchFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportBatch extends Model
{
    /** @use HasFactory<ImportBatchFactory> */
    use HasFactory;

    public const STATUS_COMPLETED = 'completed';
    public const STATUS_UNDONE = 'undone';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'user_id',
        'goal_id',
        'source_type',
        'format',
        'created_new_goal',
        'stages_count',
        'topics_count',
        'tasks_count',
        'warnings_count',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'created_new_goal' => 'boolean',
            'stages_count' => 'integer',
            'topics_count' => 'integer',
            'tasks_count' => 'integer',
            'warnings_count' => 'integer',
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

    public function stages(): HasMany
    {
        return $this->hasMany(Stage::class);
    }

    public function topics(): HasMany
    {
        return $this->hasMany(Topic::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}
