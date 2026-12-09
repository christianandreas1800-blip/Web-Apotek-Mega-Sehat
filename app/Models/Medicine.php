<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Medicine extends Model
{
    protected $guarded = [];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(Promotion::class);
    }

    public function scopeWithStock(Builder $query): Builder
    {
        return $query->withSum(
            ['batches as stock_total' => fn ($q) => $q->where('status', 'available')],
            'stock'
        );
    }

    /** Harga jual saat ini, sudah memperhitungkan promosi diskon yang sedang aktif. */
    public function currentPrice(): int
    {
        $promo = $this->promotions()
            ->where('status', 'active')
            ->where('type', 'discount')
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today())
            ->orderByDesc('discount_percent')
            ->first();

        return $promo
            ? (int) round($this->sell_price * (100 - $promo->discount_percent) / 100)
            : $this->sell_price;
    }
}