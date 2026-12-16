<?php
 
namespace App\Services;
 
use App\Models\Medicine;
use App\Models\Promotion;
use App\Models\SaleItem;
use App\Support\Notifier;
use Carbon\CarbonInterface;
 
class PromotionService
{
    /** Menyelaraskan status promosi dengan tanggal: promosi aktif yang periodenya lewat menjadi selesai. */
    public function syncStatuses(): void
    {
        Promotion::where('status', 'active')->whereDate('end_date', '<', today())->update(['status' => 'finished']);
    }
 
    /**
     * Membuat rekomendasi promosi dari tiga aturan sederhana (satu obat maksimal satu rekomendasi):
     * 1) penjualan 30 hari terakhir turun 20% atau lebih, 2) ada batch yang kedaluwarsa dalam 30 hari,
     * 3) stok berlebih dengan penjualan rendah. Angka dampak adalah nilai tetap per aturan, bukan prediksi.
     */
    public function generate(): int
    {
        $this->syncStatuses();
 
        $busy = Promotion::whereIn('status', ['recommended', 'pending', 'active'])->pluck('medicine_id')->all();
        $recent = $this->soldBetween(now()->subDays(30), now());
        $previous = $this->soldBetween(now()->subDays(60), now()->subDays(30));
        $created = 0;
 
        foreach (Medicine::withStock()->where('status', 'active')->get() as $medicine) {
            $stock = (int) $medicine->stock_total;
            if (in_array($medicine->id, $busy, true) || $stock <= 0) {
                continue;
            }
 
            $now = (int) ($recent[$medicine->id] ?? 0);
            $before = (int) ($previous[$medicine->id] ?? 0);
            $near = $medicine->batches()->where('status', 'available')->where('stock', '>', 0)
                ->whereDate('expiry_date', '>=', today())->whereDate('expiry_date', '<=', today()->addDays(30))
                ->orderBy('expiry_date')->first();
 
            if ($before >= 10 && $now <= $before * 0.8) {
                [$percent, $impact] = [15, '+15% penjualan'];
                $reason = 'Penjualan turun '.round((1 - $now / $before) * 100).'% dibanding 30 hari sebelumnya';
            } elseif ($near) {
                [$percent, $impact] = [30, '+25% penjualan'];
                $reason = "Batch {$near->batch_number} kedaluwarsa dalam {$near->daysLeft()} hari";
            } elseif ($stock >= $medicine->min_stock * 3 && $now < $medicine->min_stock) {
                [$percent, $impact] = [10, '+10% penjualan'];
                $reason = "Stok berlebih ({$stock}) dengan penjualan rendah";
            } else {
                continue;
            }
 
            Promotion::create([
                'medicine_id' => $medicine->id, 'name' => "Diskon {$percent}% {$medicine->name}", 'type' => 'discount',
                'discount_percent' => $percent, 'reason' => $reason, 'estimated_impact' => $impact, 'status' => 'recommended',
            ]);
            $created++;
        }
 
        if ($created > 0) {
            Notifier::send('promotion', "{$created} rekomendasi promosi baru", 'Periksa menu Promosi untuk menyetujui atau menolak.');
        }
 
        return $created;
    }
 
    /** @return array<int, int> medicine_id => jumlah terjual */
    private function soldBetween(CarbonInterface $from, CarbonInterface $to): array
    {
        return SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', 'completed')->whereBetween('sales.sold_at', [$from, $to])
            ->groupBy('sale_items.medicine_id')
            ->selectRaw('sale_items.medicine_id, SUM(sale_items.quantity) as total')
            ->pluck('total', 'medicine_id')->all();
    }
}
