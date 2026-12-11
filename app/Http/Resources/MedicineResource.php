<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Medicine */
class MedicineResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'category' => $this->category?->name,
            'class' => $this->class,
            'form' => $this->form,
            'unit' => $this->unit,
            'buy_price' => $this->buy_price,
            'sell_price' => $this->sell_price,
            'min_stock' => $this->min_stock,
            'stock' => (int) $this->stock_total,
            'status' => $this->status,
            'exit_method' => $this->exit_method,
        ];
    }
}