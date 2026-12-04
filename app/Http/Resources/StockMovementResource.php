<?php

namespace App\Http\Resources;

use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StockMovement */
class StockMovementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product' => $this->whenLoaded('product', fn () => new ProductResource($this->product)),
            'type' => $this->type,
            'quantity_delta' => $this->quantity_delta,
            'stock_before' => $this->stock_before,
            'stock_after' => $this->stock_after,
            'reason' => $this->reason,
            'reference_number' => $this->reference_number,
            'actor' => $this->whenLoaded('actor', fn () => new UserResource($this->actor)),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
