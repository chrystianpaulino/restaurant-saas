<?php

declare(strict_types=1);

namespace App\Domain\Payment\DTOs;

final class InitiatePaymentDTO
{
    public function __construct(
        public readonly int $orderId,
        public readonly int $tenantId,
        public readonly string $amount,
        public readonly string $method,
        public readonly string $customerName,
        public readonly string $description,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            orderId: (int) $data['order_id'],
            tenantId: (int) $data['tenant_id'],
            amount: (string) $data['amount'],
            method: $data['method'],
            customerName: $data['customer_name'],
            description: $data['description'],
        );
    }
}
