<?php
 
namespace App\Http\Controllers\Inventory;
 
use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Medicine;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Services\StockService;
use App\Support\Csv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;
 
class StockController extends Controller
{
    public const REASONS = ['Selisih stok opname', 'Barang rusak', 'Barang hilang', 'Koreksi input', 'Lainnya'];
 
    public function index(Request $request)
    {
        $medicines = Medicine::withStock()->withCount('batches')->with('category')->where('status', 'active')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('code', 'like', "%$s%")))
            ->when($request->filter === 'low', fn ($q) => $q->whereRaw(
                "COALESCE((SELECT SUM(stock) FROM batches WHERE batches.medicine_id = medicines.id AND batches.status = 'available'), 0) <= medicines.min_stock"
            ))
            ->orderBy('name')->paginate(12)->withQueryString();
 
        return view('inventory.stock.index', compact('medicines'));
    }
 
    public function show(Medicine $medicine)
    {
        $medicine->load('category');
        // Urutan FEFO: batch yang paling cepat kedaluwarsa berada paling atas.
        $batches = $medicine->batches()->orderBy('expiry_date')->orderBy('id')->get();
        $total = (int) $batches->where('status', 'available')->sum('stock');
        $value = $batches->where('status', 'available')->sum(fn ($b) => $b->stock * $medicine->buy_price);
        $movements = StockMovement::with('user')->where('medicine_id', $medicine->id)->latest('id')->limit(8)->get();
 
        return view('inventory.stock.show', compact('medicine', 'batches', 'total', 'value', 'movements'));
    }
 
    /** Jenis pergerakan pada filter Figma 7.1, dipetakan ke kolom source_type. */
    public const KINDS = ['receipt' => 'Masuk', 'sale' => 'Keluar', 'adjust' => 'Penyesuaian', 'quarantine' => 'Karantina'];
 
    public function movements(Request $request)
    {
        $query = StockMovement::with(['medicine', 'batch', 'user'])
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('source', 'like', "%$s%")
                ->orWhereHas('medicine', fn ($m) => $m->where('name', 'like', "%$s%"))))
            ->when($request->kind, fn ($q, $k) => $q->where('source_type', $k))
            ->when($request->medicine, fn ($q, $m) => $q->where('medicine_id', $m))
            ->when($request->date, fn ($q, $d) => $q->whereDate('created_at', $d))
            ->latest('id');
 
        if ($request->export === 'csv') {
            return Csv::download('riwayat-pergerakan-stok.csv',
                ['Tanggal', 'Nama Obat', 'Jenis', 'Masuk', 'Keluar', 'Sebelum', 'Sesudah', 'Sumber Transaksi', 'Pengguna'],
                $query->get()->map(fn ($mv) => [
                    $mv->created_at->format('d/m/Y H:i'), $mv->medicine->name, self::KINDS[$mv->source_type] ?? ($mv->type === 'IN' ? 'Masuk' : 'Keluar'),
                    $mv->type === 'IN' ? $mv->qty : '', $mv->type === 'OUT' ? $mv->qty : '', $mv->qty_before, $mv->qty_after,
                    $mv->source, $mv->user?->roleLabel() ?? 'Sistem',
                ]));
        }
 
        return view('inventory.stock.movements', ['movements' => $query->paginate(15)->withQueryString(), 'kinds' => self::KINDS]);
    }
 
    public function adjustForm(Medicine $medicine)
    {
        $batches = $medicine->batches()->where('stock', '>', 0)->orderBy('expiry_date')->get();
        $history = StockAdjustment::with('user')->where('medicine_id', $medicine->id)->latest('id')->limit(5)->get();
        $current = (int) $medicine->batches()->where('status', 'available')->sum('stock');
 
        return view('inventory.stock.adjust', [
            'medicine' => $medicine, 'batches' => $batches, 'reasons' => self::REASONS,
            'history' => $history, 'current' => $current,
        ]);
    }
 
    public function adjust(Request $request, Medicine $medicine, StockService $stock): RedirectResponse
    {
        $data = $request->validate([
            'batch_id' => ['required', Rule::exists('batches', 'id')->where('medicine_id', $medicine->id)],
            'direction' => ['required', Rule::in(['add', 'reduce'])],
            'qty' => ['required', 'integer', 'min:1'],
            'reason' => ['required', Rule::in(self::REASONS)],
            'note' => ['nullable', 'string', 'max:300'],
        ], [], ['batch_id' => 'Batch', 'direction' => 'Jenis penyesuaian', 'qty' => 'Jumlah', 'reason' => 'Alasan']);
 
        try {
            $stock->adjust(Batch::findOrFail($data['batch_id']), $data['direction'], $data['qty'], $data['reason'], $data['note'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withErrors(['qty' => $e->getMessage()])->withInput();
        }
 
        return redirect()->route('stock.show', $medicine)->with('success', 'Penyesuaian stok tersimpan dan tercatat pada riwayat pergerakan.');
    }
}