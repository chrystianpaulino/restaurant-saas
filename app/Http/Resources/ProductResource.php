<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'category_id'      => $this->category_id,
            'name'             => $this->name,
            'slug'             => $this->slug,
            'description'      => $this->description,
            'image_path'       => $this->image_path,
            'price'            => (float) $this->price,
            'preparation_time' => $this->preparation_time,
            'is_available'     => $this->is_available,
            'is_featured'      => $this->is_featured,
            'sort_order'       => $this->sort_order,
            'category'         => new CategoryResource($this->whenLoaded('category')),
        ];
    }
}
