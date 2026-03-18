<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'public_identifier'  => $this->public_identifier,
            'customer_name'      => $this->customer_name,
            'order_type'         => $this->order_type->value,
            'status'             => $this->status->value,
            'total_amount'       => (float) $this->total_amount,
            'preparation_time'   => $this->preparation_time,
            'estimated_ready_at' => $this->created_at?->addMinutes($this->preparation_time)->toIso8601String(),
            'notes'              => $this->notes,
            'kiosk_identifier'   => $this->kiosk_identifier,
            'ready_at'           => $this->ready_at?->toIso8601String(),
            'delivered_at'       => $this->delivered_at?->toIso8601String(),
            'items'              => OrderItemResource::collection($this->whenLoaded('items')),
            'created_at'         => $this->created_at?->toIso8601String(),
        ];
    }
}
