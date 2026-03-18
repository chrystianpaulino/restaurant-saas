<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                     => $this->id,
            'order_id'               => $this->order_id,
            'gateway'                => $this->gateway,
            'gateway_transaction_id' => $this->gateway_transaction_id,
            'method'                 => $this->method->value,
            'status'                 => $this->status->value,
            'amount'                 => (float) $this->amount,
            'paid_at'                => $this->paid_at?->toIso8601String(),
            'expires_at'             => $this->expires_at?->toIso8601String(),
        ];
    }
}
