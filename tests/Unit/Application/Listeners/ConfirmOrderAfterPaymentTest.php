<?php

namespace Tests\Unit\Application\Listeners;

use App\Domain\Order\DTOs\UpdateOrderStatusDTO;
use App\Domain\Order\Services\OrderService;
use App\Domain\Payment\Events\PaymentReceived;
use App\Enums\OrderStatus;
use App\Listeners\ConfirmOrderAfterPayment;
use App\Models\Order;
use App\Models\Payment;
use Mockery;
use Tests\TestCase;

class ConfirmOrderAfterPaymentTest extends TestCase
{
    public function test_transitions_order_from_pending_to_in_progress(): void
    {
        $orderService = Mockery::mock(OrderService::class);

        $order         = Mockery::mock(Order::class)->makePartial();
        $order->id     = 1;
        $order->status = OrderStatus::Pending;

        $payment     = Mockery::mock(Payment::class)->makePartial();
        $payment->id = 5;

        $orderService->shouldReceive('updateStatus')
            ->once()
            ->with(Mockery::on(function (UpdateOrderStatusDTO $dto) {
                return $dto->orderId === 1 && $dto->newStatus === OrderStatus::InProgress->value;
            }));

        $listener = new ConfirmOrderAfterPayment($orderService);
        $listener->handle(new PaymentReceived($payment, $order));
    }

    public function test_skips_when_order_is_not_pending(): void
    {
        $orderService = Mockery::mock(OrderService::class);

        $order         = Mockery::mock(Order::class)->makePartial();
        $order->id     = 1;
        $order->status = OrderStatus::InProgress;

        $payment     = Mockery::mock(Payment::class)->makePartial();
        $payment->id = 5;

        $orderService->shouldNotReceive('updateStatus');

        $listener = new ConfirmOrderAfterPayment($orderService);
        $listener->handle(new PaymentReceived($payment, $order));
    }
}
