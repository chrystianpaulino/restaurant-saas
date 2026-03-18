<?php

namespace App\Domain\Order\Services;

use App\Domain\Catalog\Repositories\ProductRepositoryInterface;
use App\Domain\Order\DTOs\CreateOrderDTO;
use App\Domain\Order\DTOs\UpdateOrderStatusDTO;
use App\Domain\Order\Events\OrderCreated;
use App\Domain\Order\Repositories\OrderRepositoryInterface;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private ProductRepositoryInterface $products,
        private OrderIdentifierService $identifierService,
    ) {}

    public function placeOrder(CreateOrderDTO $dto): Order
    {
        $order = DB::transaction(function () use ($dto) {
            // 1. Resolve and validate all products
            $productIds = $dto->items->pluck('productId')->all();
            $products   = $this->products->findManyByIds($productIds);

            foreach ($dto->items as $itemDto) {
                $product = $products->firstWhere('id', $itemDto->productId);
                throw_unless($product, \DomainException::class, "Product {$itemDto->productId} not found.");
                throw_unless($product->is_available, \DomainException::class, "Product '{$product->name}' is unavailable.");
            }

            // 2. Calculate totals — preparation_time = MAX across items
            $totalAmount       = 0;
            $maxPrepTime       = 0;
            $orderItemsData    = [];

            foreach ($dto->items as $itemDto) {
                $product  = $products->firstWhere('id', $itemDto->productId);
                $subtotal = $product->price * $itemDto->quantity;

                $totalAmount = bcadd((string) $totalAmount, (string) $subtotal, 2);
                $maxPrepTime = max($maxPrepTime, $product->preparation_time);

                $orderItemsData[] = [
                    'tenant_id'        => $dto->tenantId,
                    'product_id'       => $product->id,
                    'product_name'     => $product->name,
                    'unit_price'       => $product->price,
                    'quantity'         => $itemDto->quantity,
                    'preparation_time' => $product->preparation_time,
                    'subtotal'         => $subtotal,
                    'notes'            => $itemDto->notes,
                ];
            }

            // 3. Generate unique daily public identifier
            $publicIdentifier = $this->identifierService->generate();

            // 4. Create order
            $order = $this->orders->create([
                'tenant_id'         => $dto->tenantId,
                'public_identifier' => $publicIdentifier,
                'customer_name'     => $dto->customerName,
                'order_type'        => $dto->orderType,
                'status'            => OrderStatus::Pending->value,
                'total_amount'      => $totalAmount,
                'preparation_time'  => $maxPrepTime,
                'notes'             => $dto->notes,
                'kiosk_identifier'  => $dto->kioskIdentifier,
            ]);

            // 5. Create order items (price/name snapshots for audit integrity)
            $order->items()->createMany($orderItemsData);

            return $order->load('items');
        });

        // 6. Fire domain event AFTER transaction commits (broadcast to KDS + Display)
        event(new OrderCreated($order));

        return $order;
    }

    public function updateStatus(UpdateOrderStatusDTO $dto): Order
    {
        $order = $this->orders->findById($dto->orderId);
        throw_unless($order, \DomainException::class, 'Order not found.');

        $newStatus = OrderStatus::from($dto->newStatus);

        throw_unless(
            $order->status->canTransitionTo($newStatus),
            \DomainException::class,
            "Cannot transition from '{$order->status->value}' to '{$dto->newStatus}'."
        );

        return $this->orders->updateStatus($dto->orderId, $dto->newStatus);
    }
}
