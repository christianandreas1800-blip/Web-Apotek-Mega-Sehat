<?php
 
namespace App\Http\Resources;
 
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
 
/** @mixin \App\Models\DefectaNote */
class DefectaNoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'item_name' => $this->item_name,
            'medicine_id' => $this->medicine_id,
            'qty' => $this->qty,
            'note' => $this->note,
            'status' => $this->status,
            'noted_at' => $this->noted_at?->toIso8601String(),
            'created_by' => $this->user?->name,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}