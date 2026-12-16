<?php
 
namespace App\Http\Resources;
 
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
 
/** @mixin \App\Models\Promotion */
class PromotionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'medicine' => ['id' => $this->medicine_id, 'name' => $this->medicine?->name],
            'type' => $this->type,
            'discount_percent' => $this->discount_percent,
            'reason' => $this->reason,
            'estimated_impact' => $this->estimated_impact,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'status' => $this->status,
            'approved_by' => $this->approver?->name,
        ];
    }
}
