<?php
 
namespace App\Http\Controllers\Inventory;
 
use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Medicine;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;
 
class SaleController extends Controller
{
    public function create(Request $request)
    {
        $medicines = $this->sellable()
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('code', 'like', "%$s%")))
            ->when($request->category, fn ($q, $c) => $q->where('category_id', $c))
            ->orderBy('name')->get()
            // Obat yang seluruh batchnya kedaluwarsa tetap ditampilkan, ditandai merah dan tidak dapat dijual (seperti desain).
            ->each(fn ($m) => $m->expired_batch = $m->batches->isEmpty()
                ? Batch::where('medicine_id', $m->id)->where('status', 'available')->where('stock', '>', 0)->orderBy('expiry_date')->first()
                : null);
 
        $cart = session('cart', []);
        $lines = Medicine::whereIn('id', array_keys($cart))->get()->map(function ($m) use ($cart) {
            $m->qty = $cart[$m->id];
            $m->price = $m->currentPrice();
            $m->subtotal = $m->price * $m->qty;
 
            return $m;
        });
 
        return view('inventory.sales.create', [
            'medicines' => $medicines, 'lines' => $lines, 'total' => $lines->sum('subtotal'),
            'categories' => Category::orderBy('name')->get(),
            'hard' => $lines->filter(fn ($m) => in_array($m->class, ['Keras', 'Psikotropika', 'Narkotika'], true))->pluck('name'),
            // Perkiraan nomor transaksi untuk dialog Konfirmasi Pembayaran (Figma 9.1).
            'nextTrx' => 'TRX-'.str_pad((string) ((Sale::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT),
        ]);
    }
 
    public function addToCart(Request $request): RedirectResponse
    {
        $data = $request->validate(['medicine_id' => ['required', 'exists:medicines,id'], 'quantity' => ['required', 'integer', 'min:1']]);
 
        $medicine = $this->sellable()->findOrFail($data['medicine_id']);
        $cart = session('cart', []);
        $wanted = ($cart[$medicine->id] ?? 0) + $data['quantity'];
        $available = (int) $medicine->batches->sum('stock');
 
        if ($wanted > $available) {
            return back()->with('error', "Stok {$medicine->name} yang bisa dijual hanya {$available} {$medicine->unit}.");
        }
 
        $cart[$medicine->id] = $wanted;
        session(['cart' => $cart]);
 
        return back();
    }
 
    public function removeFromCart(Medicine $medicine): RedirectResponse
    {
        $cart = session('cart', []);
        unset($cart[$medicine->id]);
        session(['cart' => $cart]);
 
        return back();
    }
 
    public function clearCart(): RedirectResponse
    {
        session()->forget('cart');
 
        return back();
    }
 
    public function store(Request $request, SaleService $sales): RedirectResponse
    {
        $data = $request->validate([
            'payment_method' => ['required', Rule::in(['cash', 'qris', 'debit'])],
            'paid_amount' => ['nullable', 'required_if:payment_method,cash', 'integer', 'min:0'],
            'prescription_checked' => ['nullable', 'accepted'],
        ], ['paid_amount.required_if' => 'Isi uang yang diterima untuk pembayaran tunai.'], ['payment_method' => 'Metode pembayaran', 'paid_amount' => 'Uang diterima']);
 
        // Obat keras wajib diperiksa resepnya (centang pada dialog Konfirmasi Pembayaran).
        $hasHard = Medicine::whereIn('id', array_keys(session('cart', [])))->whereIn('class', ['Keras', 'Psikotropika', 'Narkotika'])->exists();
        if ($hasHard && ! $request->boolean('prescription_checked')) {
            return back()->with('error', 'Centang pemeriksaan resep dokter untuk obat keras sebelum menyelesaikan transaksi.')->withInput();
        }
 
        try {
            $sale = $sales->checkout($request->user(), session('cart', []), $data['payment_method'], (int) ($data['paid_amount'] ?? 0));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
 
        session()->forget('cart');
 
        return redirect()->route('sales.show', $sale)->with('success', "Transaksi {$sale->trx_number} berhasil.");
    }
 
    public function index(Request $request)
    {
        $sales = Sale::with('user')->withSum('items as item_count', 'quantity')
            ->when($request->status, fn ($q, $st) => $q->where('status', $st))
            ->when($request->q, fn ($q, $s) => $q->where('trx_number', 'like', "%$s%"))
            ->when($request->method, fn ($q, $m) => $q->where('payment_method', $m))
            ->when($request->date, fn ($q, $d) => $q->whereDate('sold_at', $d))
            ->latest('sold_at')->paginate(15)->withQueryString();
 
        $today = Sale::whereDate('sold_at', today())->where('status', 'completed');
        $stats = ['count' => (clone $today)->count(), 'total' => (int) (clone $today)->sum('total')];
 
        return view('inventory.sales.index', compact('sales', 'stats'));
    }
 
    public function show(Sale $sale)
    {
        $sale->load(['items', 'user', 'shift']);
 
        return view('inventory.sales.show', compact('sale'));
    }
 
    /** Obat aktif beserta batch yang boleh dijual (tersedia, ber-stok, belum kedaluwarsa) berurutan FEFO. */
    private function sellable()
    {
        return Medicine::where('status', 'active')->with(['batches' => fn ($q) => $q
            ->where('status', 'available')->where('stock', '>', 0)
            ->whereDate('expiry_date', '>=', today())->orderBy('expiry_date')->orderBy('id')]);
    }
}