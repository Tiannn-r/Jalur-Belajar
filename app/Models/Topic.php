<?php

namespace App\Models;

use Database\Factories\TopicFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Topic extends Model
{
    /** @use HasFactory<TopicFactory> */
    use HasFactory, SoftDeletes;

    public const STATUS_BELUM_MULAI = 'belum mulai';
    public const STATUS_SEDANG = 'sedang';
    public const STATUS_SELESAI = 'selesai';

    public const STATUSES = [
        self::STATUS_BELUM_MULAI,
        self::STATUS_SEDANG,
        self::STATUS_SELESAI,
    ];

    protected $fillable = [
        'stage_id',
        'title',
        'description',
        'estimated_hours',
        'due_date',
        'difficulty',
        'status',
        'position',
        'completed_at',
        'import_batch_id',
    ];

    protected function casts(): array
    {
        return [
            'estimated_hours' => 'decimal:2',
            'due_date' => 'date',
            'position' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->orderBy('position');
    }

    public function studySessions(): HasMany
    {
        return $this->hasMany(StudySession::class);
    }

    public function resources(): HasMany
    {
        return $this->hasMany(Resource::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class);
    }

    /**
     * Topik tidak bisa dihapus jika memuat minimal satu sub-tugas selesai (terkunci).
     */
    public function hasLockedItems(): bool
    {
        if ($this->relationLoaded('tasks')) {
            return $this->tasks->contains(fn (Task $task) => $task->isLocked());
        }

        return $this->tasks()->where('status', Task::STATUS_SELESAI)->exists();
    }
}
