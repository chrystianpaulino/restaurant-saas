<?php

namespace App\Domain\Order\Events;

use App\Models\Order;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderCancelled implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Order $order,
        public readonly string $reason,
    ) {}

    /**
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('tenant.' . $this->order->tenant_id . '.kds'),
            new PrivateChannel('tenant.' . $this->order->tenant_id . '.display'),
            new PrivateChannel('tenant.' . $this->order->tenant_id . '.admin'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'order.cancelled';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->order->id,
            'public_identifier' => $this->order->public_identifier,
            'customer_name' => $this->order->customer_name,
            'status' => $this->order->status->value,
            'reason' => $this->reason,
            'cancelled_at' => $this->order->updated_at?->toIso8601String(),
        ];
    }
}
