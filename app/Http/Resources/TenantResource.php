<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TenantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'name'          => $this->name,
            'slug'          => $this->slug,
            'plan'          => $this->plan->value,
            'status'        => $this->status->value,
            'settings'      => $this->settings,
            'trial_ends_at' => $this->trial_ends_at?->toIso8601String(),
            'created_at'    => $this->created_at?->toIso8601String(),
            'orders_count'  => $this->whenCounted('orders'),
            'users_count'   => $this->whenCounted('users'),
        ];
    }
}
