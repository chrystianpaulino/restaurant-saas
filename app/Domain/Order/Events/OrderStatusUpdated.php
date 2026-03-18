<?php

namespace App\Domain\Order\Events;

use App\Models\Order;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderStatusUpdated implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Order $order,
        public readonly string $previousStatus,
        public readonly string $newStatus,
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
        return 'order.status_updated';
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
            'previous_status' => $this->previousStatus,
            'new_status' => $this->newStatus,
            'status' => $this->newStatus,
            'preparation_time' => $this->order->preparation_time,
            'ready_at' => $this->order->ready_at?->toIso8601String(),
            'updated_at' => $this->order->updated_at?->toIso8601String(),
        ];
    }
}
