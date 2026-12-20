<?php

namespace App\Models;

use Database\Factories\GoalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Goal extends Model
{
    /** @use HasFactory<GoalFactory> */
    use HasFactory, SoftDeletes;

    public const STATUS_AKTIF = 'aktif';
    public const STATUS_DITUNDA = 'ditunda';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DIARSIPKAN = 'diarsipkan';

    public const STATUSES = [
        self::STATUS_AKTIF,
        self::STATUS_DITUNDA,
        self::STATUS_SELESAI,
        self::STATUS_DIARSIPKAN,
    ];

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'motivation',
        'start_level',
        'target_level',
        'start_date',
        'target_date',
        'priority',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'target_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function stages(): HasMany
    {
        return $this->hasMany(Stage::class)->orderBy('position');
    }

    public function topics(): HasManyThrough
    {
        return $this->hasManyThrough(Topic::class, Stage::class);
    }

    public function studySessions(): HasMany
    {
        return $this->hasMany(StudySession::class);
    }

    public function dailyActivities(): HasMany
    {
        return $this->hasMany(DailyActivity::class);
    }

    public function importBatches(): HasMany
    {
        return $this->hasMany(ImportBatch::class);
    }

    /**
     * Cek apakah tujuan ini memuat minimal satu sub-tugas terkunci (selesai).
     */
    public function hasLockedItems(): bool
    {
        return Task::query()
            ->where('status', Task::STATUS_SELESAI)
            ->whereHas('topic.stage', fn ($q) => $q->where('goal_id', $this->id))
            ->exists();
    }
}
