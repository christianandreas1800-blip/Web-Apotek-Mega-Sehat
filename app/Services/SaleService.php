<?php
 
namespace App\Services;
 
use App\Models\Medicine;
use App\Models\Sale;
use App\Models\User;
use App\Support\Notifier;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
 
class SaleService
{
    public function __construct(private StockService $stock, private ShiftService $shifts)
    {
    }
 
    /**
     * Memproses satu transaksi penjualan. Seluruh langkah berada dalam satu transaksi database:
     * jika stok tidak cukup di tengah jalan, tidak ada stok yang berkurang dan tidak ada struk yang tersimpan.
     *
     * @param  array<int, int>  $cart  medicine_id => jumlah
     */
    public function checkout(User $user, array $cart, string $method, int $paid, ?Carbon $soldAt = null): Sale
    {
        $cart = array_filter($cart, fn ($qty) => $qty > 0);
        if ($cart === []) {
            throw new RuntimeException('Keranjang masih kosong.');
        }
 
        return DB::transaction(function () use ($user, $cart, $method, $paid, $soldAt) {
            $medicines = Medicine::whereIn('id', array_keys($cart))->where('status', 'active')->get()->keyBy('id');
            if ($medicines->count() !== count($cart)) {
                throw new RuntimeException('Ada obat pada keranjang yang sudah tidak aktif.');
            }
 
            $lines = [];
            $total = 0;
            foreach ($cart as $id => $qty) {
                $price = $medicines[$id]->currentPrice();
                $lines[] = [$medicines[$id], $qty, $price];
                $total += $price * $qty;
            }
 
            if ($method === 'cash' && $paid < $total) {
                throw new RuntimeException('Uang diterima kurang dari total belanja.');
            }
            $paid = $method === 'cash' ? $paid : $total;
 
            $sale = Sale::create([
                'trx_number' => 'TMP'.Str::random(12),
                'user_id' => $user->id,
                'shift_id' => $this->shifts->current($user)?->id,
                'payment_method' => $method,
                'total' => $total,
                'paid_amount' => $paid,
                'change_amount' => $paid - $total,
                'status' => 'completed',
                'sold_at' => $soldAt ?? now(),
            ]);
            $sale->update(['trx_number' => 'TRX-'.str_pad($sale->id, 4, '0', STR_PAD_LEFT)]);
 
            foreach ($lines as [$medicine, $qty, $price]) {
                // FEFO: satu obat dapat diambil dari beberapa batch, tiap batch menjadi satu baris item.
                foreach ($this->stock->deductFefo($medicine, $qty, 'Penjualan '.$sale->trx_number, 'sale', $sale->id) as $used) {
                    $sale->items()->create([
                        'medicine_id' => $medicine->id,
                        'batch_id' => $used['batch']->id,
                        'medicine_name' => $medicine->name,
                        'batch_number' => $used['batch']->batch_number,
                        'price' => $price,
                        'quantity' => $used['qty'],
                        'subtotal' => $price * $used['qty'],
                    ]);
                }
 
                $left = $this->stock->total($medicine);
                if ($left <= $medicine->min_stock) {
                    Notifier::once('stock', "Stok {$medicine->name} menipis", "Sisa {$left} {$medicine->unit}, minimum {$medicine->min_stock}.");
                }
            }
 
            return $sale->load('items');
        });
    }
}