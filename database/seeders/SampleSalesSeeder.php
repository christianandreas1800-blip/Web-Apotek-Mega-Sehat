<?php
 
namespace Database\Seeders;
 
use App\Models\Medicine;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Seeder;
 
/**
 * Riwayat penjualan 60 hari terakhir sebagai bahan analisis dan rekomendasi promosi (F4).
 * Penjualan lama ini SUDAH TERMASUK dalam stok awal, jadi seeder tidak mengubah stok.
 */
class SampleSalesSeeder extends Seeder
{
    public function run(): void
    {
        if (Sale::exists()) {
            return;
        }
 
        mt_srand(42);
        $cashiers = User::whereIn('role', ['ttk', 'apoteker'])->where('status', 'active')->pluck('id')->all();
        $medicines = Medicine::with('batches')->get()->keyBy('code');
        $methods = ['cash', 'cash', 'qris', 'debit'];
        $number = 1;
 
        for ($daysAgo = 60; $daysAgo >= 1; $daysAgo--) {
            $recent = $daysAgo <= 30;
            // Vitamin C laku keras pada 30 hari pertama lalu menurun: contoh untuk rekomendasi promosi.
            $weights = ['OBT-001' => 4, 'OBT-002' => $recent ? 1 : 5, 'OBT-003' => 2, 'OBT-004' => 2, 'OBT-005' => 3, 'OBT-006' => 1];
 
            foreach (range(1, mt_rand(2, 4)) as $n) {
                $method = $methods[array_rand($methods)];
                $items = [];
                $total = 0;
 
                foreach (range(1, mt_rand(1, 3)) as $i) {
                    $code = $this->pick($weights);
                    if (isset($items[$code])) {
                        continue;
                    }
                    $medicine = $medicines[$code];
                    $qty = mt_rand(1, 4);
                    $items[$code] = [$medicine, $qty];
                    $total += $medicine->sell_price * $qty;
                }
 
                $paid = $method === 'cash' ? (int) (ceil($total / 5000) * 5000) : $total;
                $sale = Sale::create([
                    'trx_number' => 'TRX-H'.str_pad($number++, 4, '0', STR_PAD_LEFT),
                    'user_id' => $cashiers[array_rand($cashiers)],
                    'payment_method' => $method,
                    'total' => $total, 'paid_amount' => $paid, 'change_amount' => $paid - $total,
                    'status' => 'completed',
                    'sold_at' => now()->subDays($daysAgo)->setTime(mt_rand(8, 20), mt_rand(0, 59)),
                ]);
 
                foreach ($items as [$medicine, $qty]) {
                    $batch = $medicine->batches->first();
                    $sale->items()->create([
                        'medicine_id' => $medicine->id, 'batch_id' => $batch->id, 'medicine_name' => $medicine->name,
                        'batch_number' => $batch->batch_number, 'price' => $medicine->sell_price,
                        'quantity' => $qty, 'subtotal' => $medicine->sell_price * $qty,
                    ]);
                }
            }
        }
    }
 
    /** Memilih kode obat secara acak dengan bobot. */
    private function pick(array $weights): string
    {
        $roll = mt_rand(1, array_sum($weights));
        foreach ($weights as $code => $weight) {
            if (($roll -= $weight) <= 0) {
                return $code;
            }
        }
 
        return array_key_first($weights);
    }
}