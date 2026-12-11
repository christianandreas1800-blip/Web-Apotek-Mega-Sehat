<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\SupplierRequest;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $suppliers = Supplier::withCount('purchaseOrders')
            ->when($request->q, fn ($q, $s) => $q->where(
                fn ($w) => $w->where('company_name', 'like', "%$s%")
                    ->orWhere('code', 'like', "%$s%")
                    ->orWhere('city', 'like', "%$s%")
            ))
            ->when($request->city, fn ($q, $c) => $q->where('city', $c))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderBy('code')
            ->paginate(10)
            ->withQueryString();

        return view('master.suppliers.index', [
            'suppliers' => $suppliers,
            'cities' => Supplier::distinct()
                ->orderBy('city')
                ->pluck('city'),
        ]);
    }

    public function create()
    {
        $supplier = new Supplier([
            'code' => 'SUP-'.str_pad(
                (Supplier::max('id') ?? 0) + 1,
                3,
                '0',
                STR_PAD_LEFT
            ),
            'status' => 'active',
        ]);

        return view('master.suppliers.form', compact('supplier'));
    }

    public function store(SupplierRequest $request): RedirectResponse
    {
        Supplier::create($request->validated());

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier berhasil ditambahkan.');
    }

    public function show(Supplier $supplier)
    {
        $orders = $supplier->purchaseOrders()
            ->latest('id')
            ->limit(10)
            ->get();

        return view('master.suppliers.show', compact('supplier', 'orders'));
    }

    public function edit(Supplier $supplier)
    {
        return view('master.suppliers.form', compact('supplier'));
    }

    public function update(
        SupplierRequest $request,
        Supplier $supplier
    ): RedirectResponse {
        $supplier->update($request->validated());

        return redirect()->route('suppliers.show', $supplier)
            ->with('success', 'Data supplier berhasil diperbarui.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->purchaseOrders()->exists()) {
            $supplier->update(['status' => 'inactive']);

            return back()->with(
                'info',
                'Supplier sudah memiliki PO, jadi statusnya dinonaktifkan, bukan dihapus.'
            );
        }

        $supplier->delete();

        return back()->with('success', 'Supplier berhasil dihapus.');
    }
}