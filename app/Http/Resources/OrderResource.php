<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray($request): array
    {
        return ['id' => $this->id, 'client_id' => $this->client_id, 'status' => $this->status, 'total_amount' => $this->total_amount, 'client' => new ClientResource($this->whenLoaded('client')), 'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => ['id' => $i->id, 'product_id' => $i->product_id, 'quantity' => $i->quantity, 'unit_price' => $i->unit_price, 'product' => new ProductResource($i->product)])), 'created_at' => $this->created_at?->toIso8601String()];
    }
}
