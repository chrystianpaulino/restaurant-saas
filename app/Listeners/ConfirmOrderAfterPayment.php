<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Domain\Order\Services\OrderService;
use App\Domain\Order\DTOs\UpdateOrderStatusDTO;
use App\Domain\Payment\Events\PaymentReceived;
use App\Enums\OrderStatus;
use Illuminate\Support\Facades\Log;

class ConfirmOrderAfterPayment
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function handle(PaymentReceived $event): void
    {
        $order = $event->order;

        if ($order->status !== OrderStatus::Pending) {
            Log::info('Order already past pending status, skipping confirmation', [
                'order_id'       => $order->id,
                'current_status' => $order->status->value,
            ]);

            return;
        }

        $dto = new UpdateOrderStatusDTO(
            orderId: $order->id,
            newStatus: OrderStatus::InProgress->value,
        );

        $this->orderService->updateStatus($dto);

        Log::info('Order confirmed after payment received', [
            'order_id'   => $order->id,
            'payment_id' => $event->payment->id,
        ]);
    }
}
