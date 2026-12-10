<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function previous(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'previous_shift_id');
    }

    public function counts(): HasMany
    {
        return $this->hasMany(ShiftStockCount::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }
}