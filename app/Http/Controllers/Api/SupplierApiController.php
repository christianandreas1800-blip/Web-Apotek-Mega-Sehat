<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** GET /api/supplier (semua data, dapat disaring ?q= ?status=) dan GET /api/supplier/{id} (data spesifik). */
class SupplierApiController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $suppliers = Supplier::query()
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('company_name', 'like', "%$s%")->orWhere('code', 'like', "%$s%")->orWhere('city', 'like', "%$s%")))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderBy('code')->get();

        return SupplierResource::collection($suppliers);
    }

    public function show(Supplier $supplier): SupplierResource
    {
        return new SupplierResource($supplier);
    }
}