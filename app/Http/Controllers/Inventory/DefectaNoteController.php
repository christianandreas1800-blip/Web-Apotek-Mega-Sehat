<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\DefectaNoteRequest;
use App\Models\DefectaNote;
use App\Models\Medicine;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** CRUD catatan defecta: daftar barang yang perlu dipesan, termasuk yang belum terdaftar sebagai obat. */
class DefectaNoteController extends Controller
{
    public function index(Request $request)
    {
        $notes = DefectaNote::with(['medicine', 'user'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->where('item_name', 'like', "%$s%"))
            ->latest('id')->paginate(15)->withQueryString();

        $counts = DefectaNote::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('inventory.defecta-notes.index', compact('notes', 'counts'));
    }

    public function create(Request $request, StockService $stock)
    {
        $medicine = Medicine::find($request->query('medicine'));
        $note = new DefectaNote([
            'medicine_id' => $medicine?->id,
            'item_name' => $medicine?->name,
            'qty' => 1,
            'status' => 'pending',
        ]);
        $notes = DefectaNote::where('status', 'pending')->get()->keyBy('medicine_id');

        return view('inventory.defecta-notes.form', [
            'note' => $note,
            'medicines' => Medicine::where('status', 'active')->orderBy('name')->get(),
            'defecta' => $stock->defecta(),
            'notes' => $notes,
        ]);
    }

    public function store(DefectaNoteRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $status = $data['status'] ?? 'pending';

        DefectaNote::create([
            ...$data,
            'status' => $status,
            'noted_at' => $status === 'noted' ? now() : null,
            'user_id' => $request->user()->id,
        ]);

        return redirect()->route('defecta-notes.index')->with('success', 'Catatan defecta ditambahkan.');
    }

    public function edit(DefectaNote $defectaNote)
    {
        return view('inventory.defecta-notes.form', [
            'note' => $defectaNote,
            'medicines' => Medicine::where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function update(DefectaNoteRequest $request, DefectaNote $defectaNote): RedirectResponse
    {
        $data = $request->validated();
        $status = $data['status'] ?? $defectaNote->status;

        // Waktu pencatatan terisi saat status berubah menjadi sudah dicatat, dan dikosongkan jika dikembalikan.
        $defectaNote->update([
            ...$data,
            'status' => $status,
            'noted_at' => $status === 'noted' ? ($defectaNote->noted_at ?? now()) : null,
        ]);

        return redirect()->route('defecta-notes.index')->with('success', 'Catatan defecta diperbarui.');
    }

    public function destroy(DefectaNote $defectaNote): RedirectResponse
    {
        $defectaNote->delete();

        return back()->with('success', 'Catatan defecta dihapus.');
    }

    /** Tombol Catat pada Buku Defecta: membuat catatan dari satu baris saran sistem. */
    public function quick(Request $request, Medicine $medicine, StockService $stock): RedirectResponse
    {
        $open = DefectaNote::where('medicine_id', $medicine->id)->where('status', 'pending')->exists();
        if ($open) {
            return back()->with('info', $medicine->name.' sudah ada pada catatan yang belum ditulis ke buku.');
        }

        $row = $stock->defecta()->firstWhere('id', $medicine->id);

        DefectaNote::create([
            'medicine_id' => $medicine->id,
            'item_name' => $medicine->name,
            'qty' => max($row?->suggested ?? 1, 1),
            'note' => 'Dari saran buku defecta',
            'status' => 'pending',
            'user_id' => $request->user()->id,
        ]);

        return back()->with('success', $medicine->name.' dicatat.');
    }
}