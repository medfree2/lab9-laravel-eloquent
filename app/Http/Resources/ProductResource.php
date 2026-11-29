<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray($request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'description' => $this->description, 'price' => $this->price, 'stock' => $this->stock, 'category_id' => $this->category_id, 'category' => new CategoryResource($this->whenLoaded('category')), 'created_at' => $this->created_at?->toIso8601String(), 'updated_at' => $this->updated_at?->toIso8601String()];
    }
}
