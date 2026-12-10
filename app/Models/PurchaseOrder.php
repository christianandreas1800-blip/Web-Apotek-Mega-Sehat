<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PurchaseOrder extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['ordered_at' => 'date', 'eta_date' => 'date'];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PoStatusLog::class);
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(GoodsReceipt::class);
    }

    public const STATUS_LABEL = [
        'draft' => 'Draft',
        'ordered' => 'Dipesan',
        'shipping' => 'Dalam Pengiriman',
        'partial' => 'Diterima Sebagian',
        'received' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    public function addLog(string $status, ?string $note = null): void
    {
        $this->logs()->create([
            'status' => $status,
            'note' => $note,
            'user_id' => auth()->id(),
        ]);
    }
}