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
 * Saat TTK login, sistem mencatat stok awal tiap obat. Saat TTK akan keluar,
 * sistem menghitung stok sistem berdasarkan stok awal + barang masuk
 * - penjualan - pengeluaran lainnya.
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

            Medicine::withStock()
                ->where('status', 'active')
                ->get()
                ->each(
                    fn (Medicine $medicine) => ShiftStockCount::create([
                        'shift_id' => $shift->id,
                        'medicine_id' => $medicine->id,
                        'opening_qty' => (int) $medicine->stock_total,
                    ])
                );

            return $shift;
        });
    }

    /**
     * Baris rekap per obat.
     * Shift berjalan dihitung langsung, sedangkan shift tertutup
     * menggunakan data yang sudah tersimpan.
     */
    public function rows(Shift $shift): Collection
    {
        $counts = $shift->counts()
            ->with('medicine')
            ->get();

        if ($shift->status === 'closed') {
            return $counts->sortBy('medicine.name')->values();
        }

        $movements = StockMovement::whereBetween(
            'created_at',
            [$shift->started_at, now()]
        )->get()->groupBy('medicine_id');

        return $counts->each(function (ShiftStockCount $count) use ($movements) {
            $medicineMovements = $movements->get(
                $count->medicine_id,
                collect()
            );

            // Stok awal sudah tercatat dalam opening_qty,
            // sehingga tidak boleh dihitung kembali sebagai barang masuk.
            $count->in_qty = (int) $medicineMovements
                ->where('type', 'IN')
                ->where('source_type', '!=', 'opening')
                ->sum('qty');

            // Total obat yang terjual selama shift.
            $count->sold_qty = (int) $medicineMovements
                ->where('type', 'OUT')
                ->where('source_type', 'sale')
                ->sum('qty');

            // Pengeluaran stok selain penjualan.
            $count->other_out_qty = (int) $medicineMovements
                ->where('type', 'OUT')
                ->where('source_type', '!=', 'sale')
                ->sum('qty');

            // Perhitungan stok sistem.
            $count->system_qty = (int) $count->opening_qty
                + $count->in_qty
                - $count->sold_qty
                - $count->other_out_qty;
        })->sortBy('medicine.name')->values();
    }

    /**
     * @param array<int, int|string|null> $physical
     * Stok fisik berdasarkan medicine_id.
     * Nilai kosong berarti sama dengan stok sistem.
     */
    public function close(
        Shift $shift,
        array $physical,
        ?string $note = null
    ): Shift {
        return DB::transaction(function () use ($shift, $physical, $note) {
            foreach ($this->rows($shift) as $count) {
                $value = $physical[$count->medicine_id] ?? null;

                $count->physical_qty = (
                    $value === null || $value === ''
                )
                    ? $count->system_qty
                    : (int) $value;

                $count->diff_qty = $count->physical_qty
                    - $count->system_qty;

                $count->save();
            }

            $sales = $shift->sales()
                ->where('status', 'completed');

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