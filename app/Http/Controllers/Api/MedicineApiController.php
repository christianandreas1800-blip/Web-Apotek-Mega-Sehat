<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MedicineResource;
use App\Models\Medicine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** GET /api/obat (semua data, dapat disaring ?q= ?category= ?status=) dan GET /api/obat/{id} (data spesifik). */
class MedicineApiController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $medicines = Medicine::withStock()->with('category')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('code', 'like', "%$s%")))
            ->when($request->category, fn ($q, $c) => $q->where('category_id', $c))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderBy('code')->get();

        return MedicineResource::collection($medicines);
    }

    public function show(Medicine $medicine): MedicineResource
    {
        $medicine->load('category')->loadSum(['batches as stock_total' => fn ($q) => $q->where('status', 'available')], 'stock');

        return new MedicineResource($medicine);
    }
}