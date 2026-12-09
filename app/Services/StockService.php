<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Medicine;
use App\Models\PurchaseOrderItem;
use App\Models\SaleItem;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StockService
{
    /** Total stok tersedia (batch berstatus available) milik satu obat. */
    public function total(Medicine $medicine): int
    {
        return (int) $medicine->batches()
            ->where('status', 'available')
            ->sum('stock');
    }

    public function addBatch(
        Medicine $medicine,
        string $batchNumber,
        string $expiry,
        int $qty,
        string $source,
        ?int $receiptId = null,
        string $sourceType = 'receipt',
        ?int $sourceId = null,
    ): Batch {
        return DB::transaction(function () use (
            $medicine, $batchNumber, $expiry, $qty, $source,
            $receiptId, $sourceType, $sourceId
        ) {
            $before = $this->total($medicine);

            $batch = Batch::firstOrNew([
                'medicine_id' => $medicine->id,
                'batch_number' => $batchNumber,
            ]);

            if (! $batch->exists) {
                $batch->fill([
                    'received_at' => today(),
                    'status' => 'available',
                    'stock' => 0,
                ]);
            }

            $batch->fill([
                'expiry_date' => $expiry,
                'goods_receipt_id' => $receiptId ?? $batch->goods_receipt_id,
            ]);

            $batch->stock += $qty;
            $batch->save();

            $this->log(
                $medicine, $batch, 'IN', $qty,
                $before, $before + $qty,
                $source, $sourceType, $sourceId
            );

            return $batch;
        });
    }

    /**
     * Kurangi stok memakai aturan FEFO.
     * Batch kedaluwarsa atau berstatus karantina tidak ikut dijual.
     *
     * @return array<int, array{batch: Batch, qty: int}>
     */
    public function deductFefo(
        Medicine $medicine,
        int $qty,
        string $source,
        string $sourceType = 'sale',
        ?int $sourceId = null
    ): array {
        return DB::transaction(function () use (
            $medicine, $qty, $source, $sourceType, $sourceId
        ) {
            $batches = $medicine->batches()
                ->where('status', 'available')
                ->where('stock', '>', 0)
                ->whereDate('expiry_date', '>=', today())
                ->orderBy('expiry_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($batches->sum('stock') < $qty) {
                throw new RuntimeException(
                    "Stok {$medicine->name} tidak cukup. Tersedia {$batches->sum('stock')}, diminta {$qty}."
                );
            }

            $before = $this->total($medicine);
            $left = $qty;
            $used = [];

            foreach ($batches as $batch) {
                if ($left <= 0) {
                    break;
                }

                $take = min($batch->stock, $left);
                $batch->decrement('stock', $take);
                $left -= $take;
                $used[] = ['batch' => $batch, 'qty' => $take];

                $this->log(
                    $medicine, $batch, 'OUT', $take,
                    $before, $before - $take,
                    $source, $sourceType, $sourceId
                );

                $before -= $take;
            }

            return $used;
        });
    }

    public function adjust(
        Batch $batch,
        string $direction,
        int $qty,
        string $reason,
        ?string $note = null
    ): StockAdjustment {
        return DB::transaction(function () use ($batch, $direction, $qty, $reason, $note) {
            $batch = Batch::lockForUpdate()->findOrFail($batch->id);
            $medicine = $batch->medicine;

            if ($direction === 'reduce' && $qty > $batch->stock) {
                throw new RuntimeException('Jumlah pengurangan melebihi stok batch ini.');
            }

            $before = $this->total($medicine);
            $delta = $direction === 'add' ? $qty : -$qty;

            $batch->update(['stock' => $batch->stock + $delta]);

            $after = $batch->status === 'available' ? $before + $delta : $before;

            $this->log(
                $medicine,
                $batch,
                $direction === 'add' ? 'IN' : 'OUT',
                $qty,
                $before,
                $after,
                'Penyesuaian stok: '.$reason,
                'adjust'
            );

            return StockAdjustment::create([
                'batch_id' => $batch->id,
                'medicine_id' => $medicine->id,
                'user_id' => auth()->id(),
                'direction' => $direction,
                'qty' => $qty,
                'reason' => $reason,
                'note' => $note,
            ]);
        });
    }

    public function quarantine(Batch $batch): void
    {
        DB::transaction(function () use ($batch) {
            $medicine = $batch->medicine;
            $before = $this->total($medicine);

            $batch->update(['status' => 'quarantine']);

            if ($batch->stock > 0) {
                $this->log(
                    $medicine,
                    $batch,
                    'OUT',
                    $batch->stock,
                    $before,
                    $before - $batch->stock,
                    'Karantina batch '.$batch->batch_number,
                    'quarantine'
                );
            }
        });
    }

    public function log(
        Medicine $medicine,
        ?Batch $batch,
        string $type,
        int $qty,
        int $before,
        int $after,
        string $source,
        ?string $sourceType = null,
        ?int $sourceId = null
    ): StockMovement {
        return StockMovement::create([
            'medicine_id' => $medicine->id,
            'batch_id' => $batch?->id,
            'type' => $type,
            'qty' => $qty,
            'qty_before' => $before,
            'qty_after' => $after,
            'source' => $source,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'user_id' => auth()->id(),
        ]);
    }

    /**
     * Daftar obat yang stoknya habis atau sudah sampai batas minimum.
     * Inilah bahan untuk buku defecta.
     */
    public function defecta(): Collection
    {
        $sold = SaleItem::query()
            ->selectRaw('medicine_id, SUM(quantity) as total')
            ->whereHas('sale', fn ($q) => $q
                ->where('status', 'completed')
                ->where('sold_at', '>=', now()->subDays(7)))
            ->groupBy('medicine_id')
            ->pluck('total', 'medicine_id');

        return Medicine::withStock()
            ->where('status', 'active')
            ->get()
            ->each(function (Medicine $m) use ($sold) {
                $m->stock_now = (int) $m->stock_total;
                $m->sold_7d = (int) ($sold[$m->id] ?? 0);
                $m->suggested = max($m->min_stock * 2 - $m->stock_now, 0);
                $m->defecta_status = $m->stock_now === 0 ? 'Habis' : 'Menipis';

                $m->last_supplier = PurchaseOrderItem::where('medicine_id', $m->id)
                    ->whereHas('purchaseOrder', fn ($q) => $q->where('status', '!=', 'draft'))
                    ->with('purchaseOrder.supplier')
                    ->latest('id')
                    ->first()
                    ?->purchaseOrder->supplier->company_name;
            })
            ->filter(fn (Medicine $m) => $m->stock_now <= $m->min_stock)
            ->sortBy('stock_now')
            ->values();
    }
}