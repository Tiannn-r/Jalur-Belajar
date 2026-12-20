<?php

namespace App\Models;

use Database\Factories\RestDayFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RestDay extends Model
{
    /** @use HasFactory<RestDayFactory> */
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_CONVERTED_TO_LIT = 'converted_to_lit';

    protected $fillable = [
        'user_id',
        'rest_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'rest_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
