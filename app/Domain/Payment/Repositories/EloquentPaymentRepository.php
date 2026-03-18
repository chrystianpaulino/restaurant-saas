<?php

declare(strict_types=1);

namespace App\Domain\Payment\Repositories;

use App\Enums\PaymentStatus;
use App\Models\Payment;

class EloquentPaymentRepository implements PaymentRepositoryInterface
{
    public function findById(int $id): ?Payment
    {
        return Payment::find($id);
    }

    public function findByOrderId(int $orderId): ?Payment
    {
        return Payment::where('order_id', $orderId)->latest()->first();
    }

    public function findByGatewayTransactionId(string $txId): ?Payment
    {
        return Payment::where('gateway_transaction_id', $txId)->first();
    }

    public function findByGatewayTransactionIdForUpdate(string $txId): ?Payment
    {
        return Payment::where('gateway_transaction_id', $txId)->lockForUpdate()->first();
    }

    public function create(array $data): Payment
    {
        return Payment::create($data);
    }

    public function markAsPaid(int $id, array $rawResponse): Payment
    {
        $payment = Payment::findOrFail($id);

        $payment->update([
            'status'           => PaymentStatus::Paid->value,
            'paid_at'          => now(),
            'gateway_response' => $rawResponse,
        ]);

        return $payment->fresh();
    }

    public function markAsFailed(int $id, string $reason): Payment
    {
        $payment = Payment::findOrFail($id);

        $payment->update([
            'status'           => PaymentStatus::Failed->value,
            'gateway_response' => array_merge($payment->gateway_response ?? [], ['error' => $reason, 'failed_at' => now()->toIso8601String()]),
        ]);

        return $payment->fresh();
    }

    public function updateStatus(int $id, string $status): Payment
    {
        $payment = Payment::findOrFail($id);

        $payment->update(['status' => $status]);

        return $payment->fresh();
    }
}
