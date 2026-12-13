<?php
 
namespace App\Http\Controllers\Inventory;
 
use App\Http\Controllers\Controller;
use App\Models\Shift;
use App\Services\ShiftService;
use App\Services\StockService;
use App\Support\Csv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
 
class ShiftController extends Controller
{
    /** Halaman serah terima: muncul saat TTK menekan Keluar. */
    public function handover(Request $request, ShiftService $shifts, StockService $stock)
    {
        $user = $request->user();
        $shift = $user->usesShift() ? $shifts->open($user) : null;
 
        if (! $shift) {
            return redirect()->route('dashboard')->with('info', 'Anda tidak memakai shift, jadi tidak ada serah terima.');
        }
 
        return view('inventory.shifts.handover', [
            'shift' => $shift, 'rows' => $shifts->rows($shift), 'defecta' => $stock->defecta(), 'notes' => DefectaController::latestNotes(),
        ]);
    }
 
    public function close(Request $request, ShiftService $shifts): RedirectResponse
    {
        $shift = $shifts->current($request->user());
        abort_unless($shift, 422, 'Tidak ada shift aktif.');
 
        $data = $request->validate([
            'physical' => ['nullable', 'array'],
            'physical.*' => ['nullable', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [], ['physical.*' => 'Stok fisik', 'note' => 'Catatan']);
 
        // Setiap selisih antara stok fisik dan stok sistem wajib dijelaskan.
        $hasDiff = $shifts->rows($shift)->contains(function ($row) use ($data) {
            $value = $data['physical'][$row->medicine_id] ?? null;
 
            return $value !== null && $value !== '' && (int) $value !== $row->system_qty;
        });
        if ($hasDiff && blank($data['note'] ?? null)) {
            return back()->withErrors(['note' => 'Isi catatan karena ada selisih antara stok fisik dan stok sistem.'])->withInput();
        }
 
        $shifts->close($shift, $data['physical'] ?? [], $data['note'] ?? null);
 
        // Pengguna melihat rekap akhir lebih dulu, dapat mencetaknya, lalu menekan Keluar.
        return redirect()->route('shifts.show', $shift)->with('success', 'Shift ditutup dan rekap tersimpan. Cetak rekap bila perlu, lalu tekan Keluar.');
    }
 
    public function index()
    {
        $shifts = Shift::with('user')->withCount(['counts as diff_count' => fn ($q) => $q->where('diff_qty', '!=', 0)])
            ->latest('id')->paginate(15);
 
        return view('inventory.shifts.index', compact('shifts'));
    }
 
    public function show(Shift $shift, ShiftService $shifts)
    {
        $shift->load(['user', 'previous.user']);
 
        return view('inventory.shifts.show', ['shift' => $shift, 'rows' => $shifts->rows($shift)]);
    }
 
    public function csv(Shift $shift, ShiftService $shifts)
    {
        $rows = $shifts->rows($shift)->map(fn ($r) => [
            $r->medicine->code, $r->medicine->name, $r->medicine->unit, $r->opening_qty, $r->in_qty,
            $r->sold_qty, $r->other_out_qty, $r->system_qty, $r->physical_qty ?? '', $r->physical_qty === null ? '' : $r->diff_qty,
        ]);
 
        return Csv::download("rekap-shift-{$shift->id}.csv",
            ['Kode', 'Obat', 'Satuan', 'Stok awal', 'Masuk', 'Terjual', 'Keluar lain', 'Stok sistem', 'Stok fisik', 'Selisih'], $rows);
    }
}