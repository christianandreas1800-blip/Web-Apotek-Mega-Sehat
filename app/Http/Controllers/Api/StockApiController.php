<?php
 
namespace App\Http\Controllers\Api;
 
use App\Http\Controllers\Controller;
use App\Http\Resources\StockResource;
use App\Models\Medicine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
 
/** GET /api/stok (semua obat aktif beserta stoknya, dapat disaring ?q=) dan GET /api/stok/{id} (satu obat beserta batch FEFO). */
class StockApiController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $medicines = Medicine::withStock()->where('status', 'active')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('code', 'like', "%$s%")))
            ->orderBy('name')->get();
 
        return StockResource::collection($medicines);
    }
 
    public function show(Medicine $medicine): StockResource
    {
        $medicine->load(['batches' => fn ($q) => $q->orderBy('expiry_date')->orderBy('id')])
            ->loadSum(['batches as stock_total' => fn ($q) => $q->where('status', 'available')], 'stock');
 
        return new StockResource($medicine);
    }
}