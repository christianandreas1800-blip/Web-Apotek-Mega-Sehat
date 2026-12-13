<?php
 
namespace App\Http\Resources;
 
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
 
/** @mixin \App\Models\Medicine */
class StockResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $stock = (int) $this->stock_total;
 
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'unit' => $this->unit,
            'stock' => $stock,
            'min_stock' => $this->min_stock,
            'status' => $stock === 0 ? 'Habis' : ($stock <= $this->min_stock ? 'Menipis' : 'Aman'),
            'batches' => $this->whenLoaded('batches', fn () => $this->batches->map(fn ($b) => [
                'batch_number' => $b->batch_number,
                'expiry_date' => $b->expiry_date->toDateString(),
                'days_left' => $b->daysLeft(),
                'stock' => $b->stock,
                'status' => $b->status,
            ])),
        ];
    }
}