<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Cart */
class CartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $items = CartItemResource::collection($this->whenLoaded('items'));
        $subtotal = $this->relationLoaded('items')
            ? $this->items->sum(fn ($item) => $item->quantity * $item->unit_price)
            : 0;

        return [
            'id' => $this->id,
            'status' => $this->status,
            'items' => $items,
            'items_count' => $this->relationLoaded('items') ? $this->items->sum('quantity') : 0,
            'subtotal' => (float) $subtotal,
        ];
    }
}
