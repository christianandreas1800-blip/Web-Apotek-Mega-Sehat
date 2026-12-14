<?php
 
namespace App\Http\Controllers\Api;
 
use App\Http\Controllers\Controller;
use App\Http\Resources\PromotionResource;
use App\Models\Promotion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
 
/** GET /api/promosi (semua data, dapat disaring ?status=) dan GET /api/promosi/{id} (data spesifik). */
class PromotionApiController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $promotions = Promotion::with(['medicine', 'approver'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest('id')->get();
 
        return PromotionResource::collection($promotions);
    }
 
    public function show(Promotion $promotion): PromotionResource
    {
        return new PromotionResource($promotion->load(['medicine', 'approver']));
    }
}
