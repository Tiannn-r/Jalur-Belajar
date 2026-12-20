<?php

namespace App\Models;

use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    public const STATUS_BELUM = 'belum';
    public const STATUS_DIJEDA = 'dijeda';
    public const STATUS_SELESAI = 'selesai';

    public const STATUSES = [
        self::STATUS_BELUM,
        self::STATUS_DIJEDA,
        self::STATUS_SELESAI,
    ];

    protected $fillable = [
        'topic_id',
        'title',
        'status',
        'is_done',
        'position',
        'completed_at',
        'import_batch_id',
    ];

    protected function casts(): array
    {
        return [
            'is_done' => 'boolean',
            'position' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function studySessions(): HasMany
    {
        return $this->hasMany(StudySession::class)->orderByDesc('started_at');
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
     * Sub-tugas berstatus selesai bersifat terkunci permanen.
     */
    public function isLocked(): bool
    {
        return $this->status === self::STATUS_SELESAI || (bool) $this->is_done;
    }
}
