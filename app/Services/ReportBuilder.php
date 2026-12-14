<?php
 
namespace App\Services;
 
use App\Models\Batch;
use App\Models\GoodsReceiptItem;
use App\Models\Medicine;
use App\Models\Promotion;
use App\Models\PurchaseOrder;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Shift;
use App\Models\StockMovement;
use Carbon\Carbon;
 
/** Satu method per jenis laporan. Setiap method mengembalikan ['headers' => [...], 'rows' => [...]]. */
class ReportBuilder
{
    /** Urutan dan nama tab mengikuti Figma 11; dua tab terakhir tambahan (per obat dan serah terima shift). */
    public const TYPES = [
        'medicines' => 'Data Obat', 'stock' => 'Stok', 'movements' => 'Stok Masuk & Keluar', 'purchase_orders' => 'Pengadaan',
        'receipts' => 'Penerimaan', 'expiry' => 'Kedaluwarsa', 'sales' => 'Penjualan', 'promotions' => 'Promosi',
        'sold_items' => 'Penjualan per Obat', 'shifts' => 'Serah Terima Shift',
    ];
 
    private const METHOD = ['cash' => 'Tunai', 'qris' => 'QRIS', 'debit' => 'Debit'];
 
    public function build(string $type, Carbon $from, Carbon $to, ?int $category = null): array
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();
 
        return match ($type) {
            'sales' => $this->sales($from, $to),
            'sold_items' => $this->soldItems($from, $to),
            'medicines' => $this->medicines($category),
            'stock' => $this->stock($category),
            'movements' => $this->movements($from, $to),
            'purchase_orders' => $this->purchaseOrders($from, $to),
            'receipts' => $this->receipts($from, $to),
            'expiry' => $this->expiry(),
            'promotions' => $this->promotions($from, $to),
            'shifts' => $this->shifts($from, $to),
        };
    }
 
    private function sales(Carbon $from, Carbon $to): array
    {
        $rows = Sale::with('user')->withSum('items as item_count', 'quantity')->where('status', 'completed')
            ->whereBetween('sold_at', [$from, $to])->latest('sold_at')->get()
            ->map(fn ($s) => [$s->sold_at->format('d/m/Y'), $s->trx_number, (int) $s->item_count.' item', 'Rp '.number_format($s->total, 0, ',', '.'), self::METHOD[$s->payment_method], $s->user->roleLabel()]);
 
        return ['headers' => ['Tanggal', 'Nomor Transaksi', 'Jumlah Item', 'Total', 'Metode', 'Kasir'], 'rows' => $rows];
    }
 
    /** Empat kartu ringkasan laporan penjualan (Figma 11). */
    public function salesSummary(Carbon $from, Carbon $to): array
    {
        $sales = Sale::where('status', 'completed')->whereBetween('sold_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);
        $total = (int) (clone $sales)->sum('total');
        $days = (int) $from->diffInDays($to) + 1;
 
        return [
            'total' => $total,
            'count' => (clone $sales)->count(),
            'units' => (int) SaleItem::whereIn('sale_id', (clone $sales)->select('id'))->sum('quantity'),
            'perDay' => intdiv($total, max($days, 1)),
            'days' => $days,
        ];
    }
 
    private function soldItems(Carbon $from, Carbon $to): array
    {
        $rows = SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', 'completed')->whereBetween('sales.sold_at', [$from, $to])
            ->groupBy('sale_items.medicine_name')
            ->selectRaw('sale_items.medicine_name as name, SUM(sale_items.quantity) as qty, SUM(sale_items.subtotal) as revenue')
            ->orderByDesc('qty')->get()->map(fn ($r) => [$r->name, (int) $r->qty, (int) $r->revenue]);
 
        return ['headers' => ['Obat', 'Jumlah terjual', 'Pendapatan (Rp)'], 'rows' => $rows];
    }
 
    private function medicines(?int $category): array
    {
        $rows = Medicine::withStock()->with('category')->when($category, fn ($q, $c) => $q->where('category_id', $c))->orderBy('code')->get()
            ->map(fn ($m) => [$m->code, $m->name, $m->category->name, $m->class, $m->form, $m->unit, $m->buy_price, $m->sell_price, $m->min_stock, (int) $m->stock_total, $m->status === 'active' ? 'Aktif' : 'Nonaktif']);
 
        return ['headers' => ['Kode', 'Nama', 'Kategori', 'Golongan', 'Sediaan', 'Satuan', 'Harga beli (Rp)', 'Harga jual (Rp)', 'Stok minimum', 'Stok', 'Status'], 'rows' => $rows];
    }
 
    private function stock(?int $category): array
    {
        $rows = Medicine::withStock()->withCount('batches')->with('category')->when($category, fn ($q, $c) => $q->where('category_id', $c))->orderBy('name')->get()
            ->map(function ($m) {
                $stock = (int) $m->stock_total;
 
                return [$m->code, $m->name, $m->category->name, $stock, $m->min_stock, $m->batches_count, $stock === 0 ? 'Habis' : ($stock <= $m->min_stock ? 'Menipis' : 'Aman')];
            });
 
        return ['headers' => ['Kode', 'Obat', 'Kategori', 'Stok', 'Minimum', 'Jumlah batch', 'Status'], 'rows' => $rows];
    }
 
    private function movements(Carbon $from, Carbon $to): array
    {
        $rows = StockMovement::with(['medicine', 'batch', 'user'])->whereBetween('created_at', [$from, $to])->orderBy('id')->get()
            ->map(fn ($m) => [$m->created_at->format('d/m/Y H:i'), $m->medicine->name, $m->batch?->batch_number ?? '-', $m->type === 'IN' ? 'Masuk' : 'Keluar', $m->qty, $m->qty_before, $m->qty_after, $m->source, $m->user?->name ?? 'Sistem']);
 
        return ['headers' => ['Waktu', 'Obat', 'Batch', 'Jenis', 'Jumlah', 'Sebelum', 'Sesudah', 'Sumber', 'Oleh'], 'rows' => $rows];
    }
 
    private function purchaseOrders(Carbon $from, Carbon $to): array
    {
        $rows = PurchaseOrder::with('supplier')->whereBetween('ordered_at', [$from->toDateString(), $to->toDateString()])->orderBy('ordered_at')->get()
            ->map(fn ($p) => [$p->po_number, $p->supplier->company_name, $p->ordered_at->format('d/m/Y'), $p->eta_date?->format('d/m/Y') ?? '-', PurchaseOrder::STATUS_LABEL[$p->status], $p->total]);
 
        return ['headers' => ['No. PO', 'Supplier', 'Tanggal', 'Estimasi tiba', 'Status', 'Total (Rp)'], 'rows' => $rows];
    }
 
    private function receipts(Carbon $from, Carbon $to): array
    {
        $rows = GoodsReceiptItem::with(['medicine', 'goodsReceipt.purchaseOrder'])
            ->whereHas('goodsReceipt', fn ($q) => $q->whereBetween('received_at', [$from, $to]))->orderBy('id')->get()
            ->map(fn ($i) => [$i->goodsReceipt->purchaseOrder->po_number, $i->goodsReceipt->received_at->format('d/m/Y'), $i->medicine->name, $i->ordered_qty, $i->received_qty, $i->damaged_qty, $i->good_qty, $i->batch_number, $i->expiry_date->format('d/m/Y')]);
 
        return ['headers' => ['No. PO', 'Diterima', 'Obat', 'Dipesan', 'Diterima', 'Rusak', 'Masuk stok', 'Batch', 'Kedaluwarsa'], 'rows' => $rows];
    }
 
    private function expiry(): array
    {
        $rows = Batch::with('medicine')->where('stock', '>', 0)->whereDate('expiry_date', '<=', today()->addDays(90))->orderBy('expiry_date')->get()
            ->map(fn ($b) => [$b->medicine->name, $b->batch_number, $b->expiry_date->format('d/m/Y'), $b->daysLeft(), $b->stock, $b->stock * $b->medicine->buy_price, $b->status === 'quarantine' ? 'Karantina' : 'Tersedia']);
 
        return ['headers' => ['Obat', 'Batch', 'Kedaluwarsa', 'Sisa hari', 'Stok', 'Nilai (Rp)', 'Status'], 'rows' => $rows];
    }
 
    private function promotions(Carbon $from, Carbon $to): array
    {
        $rows = Promotion::with(['medicine', 'approver'])->whereBetween('created_at', [$from, $to])->orderBy('id')->get()
            ->map(fn ($p) => [$p->name, $p->medicine->name, $p->discount_percent.'%', $p->start_date?->format('d/m/Y') ?? '-', $p->end_date?->format('d/m/Y') ?? '-', $p->status, $p->approver?->name ?? '-']);
 
        return ['headers' => ['Promosi', 'Obat', 'Diskon', 'Mulai', 'Selesai', 'Status', 'Disetujui oleh'], 'rows' => $rows];
    }
 
    private function shifts(Carbon $from, Carbon $to): array
    {
        $rows = Shift::with('user')->withCount(['counts as diff_count' => fn ($q) => $q->where('diff_qty', '!=', 0)])
            ->whereBetween('started_at', [$from, $to])->orderBy('id')->get()
            ->map(fn ($s) => ['#'.$s->id, $s->user->name, $s->started_at->format('d/m/Y H:i'), $s->ended_at?->format('d/m/Y H:i') ?? '-', $s->sales_count, $s->sales_total, $s->status === 'closed' ? $s->diff_count : '-']);
 
        return ['headers' => ['Shift', 'TTK / Apoteker', 'Mulai', 'Selesai', 'Transaksi', 'Penjualan (Rp)', 'Obat berselisih'], 'rows' => $rows];
    }
}
