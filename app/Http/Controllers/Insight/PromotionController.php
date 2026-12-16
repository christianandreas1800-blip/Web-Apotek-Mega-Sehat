<?php
 
namespace App\Http\Controllers\Insight;
 
use App\Http\Controllers\Controller;
use App\Http\Requests\Insight\PromotionRequest;
use App\Models\Medicine;
use App\Models\Promotion;
use App\Models\SaleItem;
use App\Services\PromotionService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
 
class PromotionController extends Controller
{
    public const STATUS = [
        'recommended' => ['Rekomendasi', 'b-blue'], 'pending' => ['Menunggu Persetujuan', 'b-amber'], 'active' => ['Aktif', 'b-green'],
        'finished' => ['Selesai', ''], 'rejected' => ['Ditolak', 'b-red'],
    ];
 
    public function index(Request $request, PromotionService $service, StockService $stock)
    {
        $service->syncStatuses();
 
        $tab = array_key_exists((string) $request->tab, self::STATUS) ? $request->tab : 'recommended';
        $promotions = Promotion::with('medicine')->where('status', $tab)->latest('id')->get();
        $counts = Promotion::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
 
        // Kartu "Detail Alasan" di sisi kanan: promosi yang dipilih (?show=) atau yang pertama pada daftar.
        $selected = $promotions->firstWhere('id', (int) $request->show) ?? $promotions->first();
        $available = $selected ? $stock->total($selected->medicine) : 0;
        $trend = $selected ? $this->trend($selected->medicine_id) : null;
 
        return view('insight.promotions.index', compact('promotions', 'tab', 'counts', 'selected', 'available', 'trend'));
    }
 
    public function history(Request $request)
    {
        // Figma 10.2: seluruh promosi yang pernah diajukan, dengan pencarian dan filter.
        $promotions = Promotion::with(['medicine', 'approver'])->where('status', '!=', 'recommended')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhereHas('medicine', fn ($m) => $m->where('name', 'like', "%$s%"))))
            ->when($request->status, fn ($q, $st) => $q->where('status', $st))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->when($request->period, fn ($q, $p) => $q->whereYear('start_date', substr($p, 0, 4))->whereMonth('start_date', substr($p, 5, 2)))
            ->latest('id')->paginate(15)->withQueryString();
 
        return view('insight.promotions.history', compact('promotions'));
    }
 
    public function generate(PromotionService $service): RedirectResponse
    {
        $created = $service->generate();
 
        return back()->with($created ? 'success' : 'info', $created ? "{$created} rekomendasi promosi baru dibuat." : 'Belum ada obat yang memenuhi aturan rekomendasi.');
    }
 
    public function create()
    {
        $promotion = new Promotion(['type' => 'discount', 'discount_percent' => 10, 'start_date' => today(), 'end_date' => today()->addDays(14)]);
 
        return view('insight.promotions.form', ['promotion' => $promotion, 'medicines' => $this->medicines()]);
    }
 
    public function store(PromotionRequest $request): RedirectResponse
    {
        $data = $request->validated();
 
        if ($this->hasRunningPromotion((int) $data['medicine_id'])) {
            return back()->withErrors(['medicine_id' => 'Obat ini sudah memiliki promosi yang berjalan atau menunggu persetujuan.'])->withInput();
        }
 
        // Dibuat langsung oleh Admin/Apoteker, jadi tidak perlu persetujuan lagi.
        $promotion = Promotion::create([
            ...$data,
            'name' => ($data['name'] ?? null) ?: 'Diskon '.$data['discount_percent'].'% '.Medicine::find($data['medicine_id'])->name,
            'reason' => ($data['reason'] ?? null) ?: 'Dibuat manual',
            'type' => 'discount',
            'status' => $this->statusFor($data['start_date'], $data['end_date']),
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);
 
        return redirect()->route('promotions.show', $promotion)->with('success', 'Promosi ditambahkan.');
    }
 
    public function edit(Promotion $promotion)
    {
        abort_if(in_array($promotion->status, ['finished', 'rejected'], true), 422, 'Promosi yang sudah selesai atau ditolak tidak dapat diubah.');
 
        return view('insight.promotions.form', ['promotion' => $promotion, 'medicines' => $this->medicines()]);
    }
 
    public function update(PromotionRequest $request, Promotion $promotion): RedirectResponse
    {
        abort_if(in_array($promotion->status, ['finished', 'rejected'], true), 422, 'Promosi yang sudah selesai atau ditolak tidak dapat diubah.');
        $data = $request->validated();
 
        if ((int) $data['medicine_id'] !== $promotion->medicine_id && $this->hasRunningPromotion((int) $data['medicine_id'])) {
            return back()->withErrors(['medicine_id' => 'Obat ini sudah memiliki promosi yang berjalan atau menunggu persetujuan.'])->withInput();
        }
 
        $promotion->update([
            ...$data,
            'name' => $data['name'] ?: $promotion->name,
            'reason' => $data['reason'] ?: $promotion->reason,
            // Rekomendasi dan pengajuan tetap menunggu keputusan; promosi yang sudah disetujui mengikuti tanggal barunya.
            'status' => in_array($promotion->status, ['recommended', 'pending'], true) ? $promotion->status : $this->statusFor($data['start_date'], $data['end_date']),
        ]);
 
        return redirect()->route('promotions.show', $promotion)->with('success', 'Promosi diperbarui.');
    }
 
    public function destroy(Promotion $promotion): RedirectResponse
    {
        if ($promotion->status === 'active' && $promotion->start_date?->lte(today())) {
            return back()->with('error', 'Promosi yang sedang aktif tidak dapat dihapus. Ubah tanggal selesainya agar berakhir lebih awal.');
        }
 
        $promotion->delete();
 
        return redirect()->route('promotions.index')->with('success', 'Promosi dihapus.');
    }
 
    public function show(Promotion $promotion, StockService $stock)
    {
        $promotion->load(['medicine', 'approver', 'submitter']);
        $available = $stock->total($promotion->medicine);
 
        return view('insight.promotions.show', compact('promotion', 'available'));
    }
 
    /** Figma 10: rekomendasi diajukan dulu, lalu diputuskan pada halaman Persetujuan Promosi (10.1). */
    public function submit(Request $request, Promotion $promotion): RedirectResponse
    {
        abort_unless($promotion->status === 'recommended', 422, 'Hanya rekomendasi yang dapat diajukan.');
        $promotion->update(['status' => 'pending', 'submitted_by' => $request->user()->id, 'submitted_at' => now()]);
 
        return redirect()->route('promotions.show', $promotion)->with('success', 'Rekomendasi diajukan untuk persetujuan.');
    }
 
    public function approve(Request $request, Promotion $promotion): RedirectResponse
    {
        abort_unless(in_array($promotion->status, ['recommended', 'pending'], true), 422, 'Promosi ini sudah diputuskan.');
 
        $data = $request->validate([
            'discount_percent' => ['required', 'integer', 'between:5,50'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'note' => ['nullable', 'string', 'max:200'],
        ], [
            'discount_percent.between' => 'Diskon harus antara 5% dan 50%.',
            'start_date.after_or_equal' => 'Tanggal mulai tidak boleh sebelum hari ini.',
            'end_date.after_or_equal' => 'Tanggal berakhir tidak boleh sebelum tanggal mulai.',
        ], ['discount_percent' => 'Nilai diskon', 'start_date' => 'Tanggal mulai', 'end_date' => 'Tanggal berakhir']);
 
        // Disetujui berarti terbit (Aktif). Harga promo baru berlaku pada rentang tanggalnya (lihat Medicine::currentPrice).
        $promotion->update([
            ...$data,
            'status' => 'active',
            'submitted_by' => $promotion->submitted_by ?? $request->user()->id,
            'submitted_at' => $promotion->submitted_at ?? now(),
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);
 
        return redirect()->route('promotions.index', ['tab' => 'active'])->with('success', 'Promosi disetujui dan dipublikasikan.');
    }
 
    public function reject(Request $request, Promotion $promotion): RedirectResponse
    {
        abort_unless(in_array($promotion->status, ['recommended', 'pending'], true), 422, 'Promosi ini sudah diputuskan.');
        $data = $request->validate(['note' => ['required', 'string', 'max:200']], ['note.required' => 'Tulis alasan penolakan pada Catatan Persetujuan.'], ['note' => 'Catatan persetujuan']);
 
        $promotion->update(['status' => 'rejected', 'note' => $data['note'], 'approved_by' => $request->user()->id, 'approved_at' => now()]);
 
        return redirect()->route('promotions.index')->with('success', 'Promosi ditolak.');
    }
 
    private function medicines()
    {
        return Medicine::where('status', 'active')->orderBy('name')->get();
    }
 
    private function hasRunningPromotion(int $medicineId): bool
    {
        return Promotion::where('medicine_id', $medicineId)->whereIn('status', ['recommended', 'pending', 'active'])->exists();
    }
 
    /** Status dari tanggal: periode sudah lewat = selesai, selain itu aktif (harga berlaku mulai tanggal mulai). */
    private function statusFor(string $start, string $end): string
    {
        return $end < today()->toDateString() ? 'finished' : 'active';
    }
 
    /** Angka kartu Detail Alasan: penjualan 30 hari vs 30 hari sebelumnya dan rata-rata per minggu. */
    private function trend(int $medicineId): array
    {
        $sold = fn ($from, $to) => (int) SaleItem::where('medicine_id', $medicineId)
            ->whereHas('sale', fn ($q) => $q->where('status', 'completed')->whereBetween('sold_at', [$from, $to]))->sum('quantity');
        $now = $sold(now()->subDays(30), now());
        $before = $sold(now()->subDays(60), now()->subDays(30));
 
        return ['change' => $before > 0 ? (int) round(($now - $before) / $before * 100) : null, 'weekly' => (int) round($now / 4)];
    }
}
