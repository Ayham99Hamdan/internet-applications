<?php

namespace App\Http\Resources;

use App\Http\Resources\Common\HumanDateResource;
use App\Http\Resources\Common\MediaResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'price' => $this->price,
            'price_old' => $this->price * 100,
            'category_id' => $this->category_id,
            'quantity' => $this->quantity,
            'category' => $this->whenLoaded('category'),
            'image' => MediaResource::make($this->file),
            'is_active' => $this->is_active,
            'created_at' => HumanDateResource::make($this->created_at)
        ];
    }
}
