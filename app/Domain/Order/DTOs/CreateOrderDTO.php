<?php

namespace App\Domain\Order\DTOs;

use Illuminate\Support\Collection;

final class CreateOrderDTO
{
    /**
     * @param Collection<int, OrderItemDTO> $items
     */
    public function __construct(
        public readonly int $tenantId,
        public readonly string $customerName,
        public readonly string $orderType,
        public readonly Collection $items,
        public readonly ?string $notes,
        public readonly ?string $kioskIdentifier,
    ) {}

    public static function fromRequest(array $data, int $tenantId): self
    {
        return new self(
            tenantId: $tenantId,
            customerName: trim($data['customer_name']),
            orderType: $data['order_type'],
            items: collect($data['items'])->map(
                fn(array $item) => OrderItemDTO::fromArray($item)
            ),
            notes: $data['notes'] ?? null,
            kioskIdentifier: $data['kiosk_identifier'] ?? null,
        );
    }
}
