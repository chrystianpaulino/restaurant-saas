<?php

namespace App\Http\Controllers\Api\V1\Kiosk;

use App\Domain\Order\DTOs\CreateOrderDTO;
use App\Domain\Order\Services\OrderService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kiosk\PlaceOrderRequest;
use App\Http\Resources\OrderResource;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use App\Support\Helpers\TenantContext;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function __construct(
        private OrderService $orderService
    ) {}

    public function store(PlaceOrderRequest $request): JsonResponse
    {
        $tenantId = TenantContext::require()->id;

        $dto   = CreateOrderDTO::fromRequest($request->validated(), $tenantId);
        $order = $this->orderService->placeOrder($dto);

        return response()->json([
            'data'    => new OrderResource($order->load('items')),
            'message' => 'Order placed successfully.',
        ], 201);
    }

    public function paymentStatus(int $orderId): JsonResponse
    {
        if (config('app.all_payment_success')) {
            return response()->json([
                'order_id'       => $orderId,
                'order_status'   => 'confirmed',
                'payment_status' => 'paid',
                'payment'        => null,
            ]);
        }

        $order = Order::with('payments')->findOrFail($orderId);

        $payment = $order->payments()->latest()->first();

        return response()->json([
            'order_id'       => $order->id,
            'order_status'   => $order->status->value,
            'payment_status' => $payment?->status->value ?? 'no_payment',
            'payment'        => $payment ? new PaymentResource($payment) : null,
        ]);
    }
}
