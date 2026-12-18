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

    // Konstanta status topik agar konsisten saat filter dan hitung progres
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

    /**
     * Tahap induk tempat topik ini berada.
     */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    /**
     * Daftar sub-tugas (checklist) pada topik ini.
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->orderBy('position');
    }

    /**
     * Daftar sumber belajar pada topik ini.
     */
    public function resources(): HasMany
    {
        return $this->hasMany(Resource::class);
    }

    /**
     * Daftar catatan pada topik ini.
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class);
    }
}
