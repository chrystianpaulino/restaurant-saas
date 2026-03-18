<?php

namespace App\Domain\Order\Events;

use App\Models\Order;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderCreated implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Order $order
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
        return 'order.created';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $this->order->loadMissing('items');

        return [
            'id' => $this->order->id,
            'public_identifier' => $this->order->public_identifier,
            'customer_name' => $this->order->customer_name,
            'order_type' => $this->order->order_type->value,
            'status' => $this->order->status->value,
            'total_amount' => $this->order->total_amount,
            'preparation_time' => $this->order->preparation_time,
            'created_at' => $this->order->created_at?->toIso8601String(),
            'items' => $this->order->items->map(fn ($item) => [
                'product_name' => $item->product_name,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
            ])->toArray(),
        ];
    }
}
