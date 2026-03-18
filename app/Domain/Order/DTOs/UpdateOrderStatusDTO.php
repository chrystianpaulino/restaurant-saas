<?php

namespace App\Domain\Order\DTOs;

final class UpdateOrderStatusDTO
{
    public function __construct(
        public readonly int $orderId,
        public readonly string $newStatus,
    ) {}
}
