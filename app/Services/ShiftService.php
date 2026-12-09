<?php

namespace App\Services;

use App\Models\Medicine;
use App\Models\Shift;
use App\Models\ShiftStockCount;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Serah terima shift TTK.
 * Saat TTK login, sistem mencatat stok awal tiap obat. Saat TTK akan keluar, sistem
 * menghitung otomatis: stok awal + masuk - terjual - keluar lain = stok sistem.
 * TTK cukup mencocokkan dengan stok fisik, lalu angka yang sama dicatat ke buku defecta.
 */
class ShiftService
{
    public function current(User $user): ?Shift
    {
        return Shift::where('user_id', $user->id)
            ->where('status', 'open')
            ->latest('id')
            ->first();
    }

    public function open(User $user): Shift
    {
        if ($shift = $this->current($user)) {
            return $shift;
        }

        return DB::transaction(function () use ($user) {
            $previous = Shift::where('status', 'closed')
                ->latest('ended_at')
                ->first();

            $shift = Shift::create([
                'user_id' => $user->id,
                'previous_shift_id' => $previous?->id,
                'started_at' => now(),
                'status' => 'open',
            ]);

            Medicine::withStock()->where('status', 'active')->get()->each(
                fn (Medicine $m) => ShiftStockCount::create([
                    'shift_id' => $shift->id,
                    'medicine_id' => $m->id,
                    'opening_qty' => (int) $m->stock_total,
                ])
            );

            return $shift;
        });
    }

    /**
     * Baris rekap per obat. Shift yang masih berjalan dihitung langsung;
     * shift tertutup memakai data tersimpan.
     */
    public function rows(Shift $shift): Collection
    {
        $counts = $shift->counts()->with('medicine')->get();

        if ($shift->status === 'closed') {
            return $counts->sortBy('medicine.name')->values();
        }

        $movements = StockMovement::whereBetween(
            'created_at',
            [$shift->started_at, now()]
        )->get()->groupBy('medicine_id');

        return $counts->each(function (ShiftStockCount $c) use ($movements) {
            $m = $movements->get($c->medicine_id, collect());

            $c->in_qty = (int) $m->where('type', 'IN')->sum('qty');

            $c->sold_qty = (int) $m->where('type', 'OUT')
                ->where('source_type', 'sale')
                ->sum('qty');

            $c->other_out_qty = (int) $m->where('type', 'OUT')
                ->where('source_type', '!=', 'sale')
                ->sum('qty');

            $c->system_qty = $c->opening_qty
                + $c->in_qty
                - $c->sold_qty
                - $c->other_out_qty;
        })->sortBy('medicine.name')->values();
    }

    /**
     * @param array<int, int|string|null> $physical
     * stok fisik per medicine_id; kosong berarti sama dengan stok sistem
     */
    public function close(Shift $shift, array $physical, ?string $note = null): Shift
    {
        return DB::transaction(function () use ($shift, $physical, $note) {
            foreach ($this->rows($shift) as $c) {
                $value = $physical[$c->medicine_id] ?? null;

                $c->physical_qty = ($value === null || $value === '')
                    ? $c->system_qty
                    : (int) $value;

                $c->diff_qty = $c->physical_qty - $c->system_qty;
                $c->save();
            }

            $sales = $shift->sales()->where('status', 'completed');

            $shift->update([
                'ended_at' => now(),
                'status' => 'closed',
                'sales_count' => $sales->count(),
                'sales_total' => (int) $sales->sum('total'),
                'closing_note' => $note,
            ]);

            return $shift->refresh();
        });
    }
}