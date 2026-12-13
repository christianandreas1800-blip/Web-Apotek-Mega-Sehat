<?php
 
namespace App\Http\Controllers\Api;
 
use App\Http\Controllers\Controller;
use App\Http\Resources\DefectaNoteResource;
use App\Models\DefectaNote;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
 
/**
 * GET /api/defecta           saran buku defecta dari sistem (obat habis atau menipis)
 * GET /api/catatan-defecta   semua catatan defecta (dapat disaring ?status=pending|noted)
 * GET /api/catatan-defecta/{id}  satu catatan
 */
class DefectaApiController extends Controller
{
    public function index(StockService $stock): JsonResponse
    {
        $data = $stock->defecta()->map(fn ($m) => [
            'id' => $m->id, 'code' => $m->code, 'name' => $m->name, 'unit' => $m->unit,
            'stock' => $m->stock_now, 'min_stock' => $m->min_stock, 'sold_7d' => $m->sold_7d,
            'suggested' => $m->suggested, 'last_supplier' => $m->last_supplier, 'status' => $m->defecta_status,
        ])->values();
 
        return response()->json(['data' => $data]);
    }
 
    public function notes(Request $request): AnonymousResourceCollection
    {
        $notes = DefectaNote::with('user')->when($request->status, fn ($q, $s) => $q->where('status', $s))->latest('id')->get();
 
        return DefectaNoteResource::collection($notes);
    }
 
    public function note(DefectaNote $defectaNote): DefectaNoteResource
    {
        return new DefectaNoteResource($defectaNote->load('user'));
    }
}