<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\MedicineRequest;
use App\Models\Category;
use App\Models\Medicine;
use App\Models\PurchaseOrderItem;
use App\Models\SaleItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MedicineController extends Controller
{
    public function index(Request $request)
    {
        $medicines = Medicine::withStock()->with('category')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")
                ->orWhere('code', 'like', "%$s%")))
            ->when($request->category, fn ($q, $c) => $q->where('category_id', $c))
            ->when($request->class, fn ($q, $c) => $q->where('class', $c))
            ->when($request->form, fn ($q, $f) => $q->where('form', $f))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderBy('code')->paginate(10)->withQueryString();

        return view('master.medicines.index', [
            'medicines' => $medicines,
            'categories' => Category::orderBy('name')->get(),
            'forms' => Medicine::distinct()->orderBy('form')->pluck('form'),
            'stats' => [
                'total' => Medicine::count(),
                'active' => Medicine::where('status', 'active')->count(),
            ],
        ]);
    }

    public function create()
    {
        $medicine = new Medicine([
            'code' => 'OBT-'.str_pad((Medicine::max('id') ?? 0) + 1, 3, '0', STR_PAD_LEFT),
            'class' => 'Bebas',
            'status' => 'active',
            'min_stock' => 10,
            'exit_method' => 'FEFO',
        ]);

        return view('master.medicines.form', [
            'medicine' => $medicine,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(MedicineRequest $request): RedirectResponse
    {
        Medicine::create($request->validated());

        return redirect()->route('medicines.index')
            ->with('success', 'Obat berhasil ditambahkan.');
    }

    public function edit(Medicine $medicine)
    {
        return view('master.medicines.form', [
            'medicine' => $medicine,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(MedicineRequest $request, Medicine $medicine): RedirectResponse
    {
        $medicine->update($request->validated());

        return redirect()->route('medicines.index')
            ->with('success', 'Data obat berhasil diperbarui.');
    }

    /**
     * Obat yang sudah punya riwayat tidak dihapus, hanya dinonaktifkan,
     * supaya laporan lama tetap utuh.
     */
    public function destroy(Medicine $medicine): RedirectResponse
    {
        $hasHistory = $medicine->batches()->exists()
            || PurchaseOrderItem::where('medicine_id', $medicine->id)->exists()
            || SaleItem::where('medicine_id', $medicine->id)->exists();

        if ($hasHistory) {
            $medicine->update(['status' => 'inactive']);

            return back()->with(
                'info',
                'Obat sudah memiliki riwayat transaksi, jadi statusnya dinonaktifkan, bukan dihapus.'
            );
        }

        $medicine->delete();

        return back()->with('success', 'Obat berhasil dihapus.');
    }
}