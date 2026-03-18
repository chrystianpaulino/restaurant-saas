<?php

namespace App\Http\Controllers\Api\V1\Kds;

use App\Domain\Order\DTOs\UpdateOrderStatusDTO;
use App\Domain\Order\Services\OrderService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kds\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;

class KdsOrderController extends Controller
{
    public function __construct(
        private OrderService $orderService
    ) {}

    public function index(): JsonResponse
    {
        $orders = Order::with(['items'])
            ->active()
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'data' => OrderResource::collection($orders),
        ]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, int $orderId): JsonResponse
    {
        $dto   = new UpdateOrderStatusDTO($orderId, $request->validated('status'));
        $order = $this->orderService->updateStatus($dto);

        return response()->json([
            'data'    => new OrderResource($order->load('items')),
            'message' => "Order status updated to '{$order->status->value}'.",
        ]);
    }
}
