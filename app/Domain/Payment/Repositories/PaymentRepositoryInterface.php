<?php

declare(strict_types=1);

namespace App\Domain\Payment\Repositories;

use App\Models\Payment;

interface PaymentRepositoryInterface
{
    public function findById(int $id): ?Payment;

    public function findByOrderId(int $orderId): ?Payment;

    public function findByGatewayTransactionId(string $txId): ?Payment;

    public function findByGatewayTransactionIdForUpdate(string $txId): ?Payment;

    public function create(array $data): Payment;

    public function markAsPaid(int $id, array $rawResponse): Payment;

    public function markAsFailed(int $id, string $reason): Payment;

    public function updateStatus(int $id, string $status): Payment;
}
