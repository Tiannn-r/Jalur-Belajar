<?php

namespace App\Models;

use Database\Factories\StageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stage extends Model
{
    /** @use HasFactory<StageFactory> */
    use HasFactory;

    protected $fillable = [
        'goal_id',
        'title',
        'description',
        'position',
        'import_batch_id',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

    public function topics(): HasMany
    {
        return $this->hasMany(Topic::class)->orderBy('position');
    }

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class);
    }

    /**
     * Tahap dianggap memuat item terkunci bila ada sub-tugas berstatus selesai di dalamnya.
     */
    public function hasLockedItems(): bool
    {
        return Task::query()
            ->where('status', Task::STATUS_SELESAI)
            ->whereHas('topic', fn ($q) => $q->where('stage_id', $this->id))
            ->exists();
    }
}
