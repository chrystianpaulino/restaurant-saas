<?php

namespace App\Domain\Order\Repositories;

use App\Models\Order;
use Illuminate\Support\Collection;

interface OrderRepositoryInterface
{
    public function findById(int $id): ?Order;
    public function findByPublicIdentifier(string $identifier): ?Order;
    public function getActiveOrders(): Collection;
    public function getByStatus(string $status): Collection;
    public function create(array $data): Order;
    public function updateStatus(int $orderId, string $status): Order;
    public function getLastIdentifierSequence(): int;
}
