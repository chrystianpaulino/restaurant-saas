<?php

namespace App\Domain\Order\Repositories;

use App\Domain\Order\Events\OrderCancelled;
use App\Domain\Order\Events\OrderStatusUpdated;
use App\Models\Order;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EloquentOrderRepository implements OrderRepositoryInterface
{
    public function findById(int $id): ?Order
    {
        return Order::with(['items', 'payments'])->find($id);
    }

    public function findByPublicIdentifier(string $identifier): ?Order
    {
        return Order::with(['items'])->where('public_identifier', $identifier)->first();
    }

    public function getActiveOrders(): Collection
    {
        return Order::with(['items.product'])
            ->active()
            ->orderBy('created_at')
            ->get();
    }

    public function getByStatus(string $status): Collection
    {
        return Order::with(['items.product'])
            ->where('status', $status)
            ->orderBy('created_at')
            ->get();
    }

    public function create(array $data): Order
    {
        return Order::create($data);
    }

    public function updateStatus(int $orderId, string $status): Order
    {
        return DB::transaction(function () use ($orderId, $status) {
            $order          = Order::lockForUpdate()->findOrFail($orderId);
            $previousStatus = $order->status->value;

            $order->status = $status;

            if ($status === 'ready') {
                $order->ready_at = now();
            } elseif ($status === 'delivered') {
                $order->delivered_at = now();
            }

            $order->save();

            $order = $order->fresh(['items']);

            event(new OrderStatusUpdated($order, $previousStatus, $status));

            if ($status === 'cancelled') {
                event(new OrderCancelled($order, 'Status transitioned to cancelled'));
            }

            return $order;
        });
    }

    public function getLastIdentifierSequence(): int
    {
        $last = Order::whereDate('created_at', today())
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();

        if (! $last) {
            return 0;
        }

        return (int) str($last->public_identifier)->after('-')->toString();
    }
}
