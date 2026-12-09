<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShiftStockCount extends Model
{
    protected $guarded = [];

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }
}