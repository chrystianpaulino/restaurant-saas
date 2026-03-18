<?php

declare(strict_types=1);

namespace App\Domain\Payment\Services;

use App\Domain\Payment\Contracts\PaymentGatewayInterface;
use App\Domain\Payment\DTOs\InitiatePaymentDTO;
use App\Domain\Payment\Events\PaymentFailed;
use App\Domain\Payment\Events\PaymentReceived;
use App\Domain\Payment\Repositories\PaymentRepositoryInterface;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    /**
     * @param  PaymentGatewayInterface[]  $gateways
     */
    public function __construct(
        private readonly PaymentRepositoryInterface $payments,
        private readonly array $gateways,
    ) {}

    /**
     * Initiate a PIX payment for the given order.
     *
     * @return array{payment_id: int, pix_qr_code: ?string, pix_qr_code_base64: ?string, expires_at: ?string}
     */
    public function initiatePixPayment(int $orderId, int $tenantId, string $amount, string $customerName): array
    {
        $gateway = $this->findGatewayByMethod('pix');

        return DB::transaction(function () use ($gateway, $orderId, $tenantId, $amount, $customerName) {
            $payment = $this->payments->create([
                'tenant_id'  => $tenantId,
                'order_id'   => $orderId,
                'gateway'    => $gateway->identifier(),
                'method'     => PaymentMethod::Pix->value,
                'status'     => PaymentStatus::Pending->value,
                'amount'     => $amount,
                'expires_at' => now()->addMinutes(30),
            ]);

            $dto = new InitiatePaymentDTO(
                orderId: $orderId,
                tenantId: $tenantId,
                amount: $amount,
                method: 'pix',
                customerName: $customerName,
                description: "Order #{$orderId} payment",
            );

            $result = $gateway->initiate($dto);

            if ($result->status === 'failed') {
                $this->payments->markAsFailed($payment->id, $result->errorMessage ?? 'Gateway initiation failed');

                event(new PaymentFailed($payment->fresh(), $result->errorMessage ?? 'Gateway initiation failed'));

                Log::warning('PIX payment initiation failed', [
                    'payment_id' => $payment->id,
                    'order_id'   => $orderId,
                    'error'      => $result->errorMessage,
                ]);

                return [
                    'payment_id'       => $payment->id,
                    'status'           => 'failed',
                    'error'            => $result->errorMessage,
                    'pix_qr_code'      => null,
                    'pix_qr_code_base64' => null,
                    'expires_at'       => null,
                ];
            }

            $updateData = ['gateway_response' => $result->rawResponse];

            if ($result->gatewayTransactionId) {
                $updateData['gateway_transaction_id'] = $result->gatewayTransactionId;
            }
            if ($result->pixExpiresAt) {
                $updateData['expires_at'] = $result->pixExpiresAt;
            }

            $payment->update($updateData);

            Log::info('PIX payment initiated successfully', [
                'payment_id'     => $payment->id,
                'order_id'       => $orderId,
                'transaction_id' => $result->gatewayTransactionId,
            ]);

            return [
                'payment_id'         => $payment->id,
                'pix_qr_code'        => $result->pixQrCode,
                'pix_qr_code_base64' => $result->pixQrCodeBase64,
                'expires_at'         => $result->pixExpiresAt?->toIso8601String(),
            ];
        });
    }

    /**
     * Check and potentially update payment status for an order.
     *
     * @return array{status: string, paid_at: ?string}
     */
    public function checkPaymentStatus(int $orderId): array
    {
        $payment = $this->payments->findByOrderId($orderId);

        if ($payment === null) {
            return ['status' => 'no_payment', 'paid_at' => null];
        }

        if ($payment->isPaid()) {
            return [
                'status'  => PaymentStatus::Paid->value,
                'paid_at' => $payment->paid_at?->toIso8601String(),
            ];
        }

        if ($payment->status !== PaymentStatus::Pending) {
            return [
                'status'  => $payment->status->value,
                'paid_at' => null,
            ];
        }

        if (empty($payment->gateway_transaction_id)) {
            return [
                'status'  => $payment->status->value,
                'paid_at' => null,
            ];
        }

        $gateway = $this->findGatewayByIdentifier($payment->gateway);
        $result  = $gateway->queryStatus($payment->gateway_transaction_id);

        if ($result->status === 'paid') {
            $payment = DB::transaction(function () use ($payment, $result) {
                $locked = Payment::where('id', $payment->id)
                    ->lockForUpdate()
                    ->first();

                if ($locked === null || $locked->isPaid()) {
                    return $locked;
                }

                return $this->payments->markAsPaid($locked->id, $result->rawResponse);
            });

            if ($payment !== null && $payment->isPaid()) {
                $order = $payment->order;

                if ($order === null) {
                    Log::critical('PaymentReceived: order not found for payment', [
                        'payment_id' => $payment->id,
                        'order_id'   => $payment->order_id,
                    ]);
                } else {
                    event(new PaymentReceived($payment, $order));
                }

                Log::info('Payment confirmed via status check', [
                    'payment_id' => $payment->id,
                    'order_id'   => $orderId,
                ]);
            }

            return [
                'status'  => PaymentStatus::Paid->value,
                'paid_at' => $payment?->paid_at?->toIso8601String(),
            ];
        }

        if ($result->status === 'failed') {
            $this->payments->markAsFailed($payment->id, $result->errorMessage ?? 'Payment failed at gateway');

            event(new PaymentFailed($payment->fresh(), $result->errorMessage ?? 'Payment failed at gateway'));
        }

        return [
            'status'  => $result->status,
            'paid_at' => null,
        ];
    }

    /**
     * Process an incoming webhook from a payment gateway (idempotent).
     */
    public function processWebhook(string $gatewayIdentifier, array $payload): void
    {
        $gateway = $this->findGatewayByIdentifier($gatewayIdentifier);
        $result  = $gateway->processWebhook($payload);

        if ($result->gatewayTransactionId === null) {
            Log::warning('Webhook missing gateway transaction ID', [
                'gateway' => $gatewayIdentifier,
                'payload' => $payload,
            ]);

            return;
        }

        $txId = $result->gatewayTransactionId;

        DB::transaction(function () use ($txId, $gatewayIdentifier, $result) {
            $payment = $this->payments->findByGatewayTransactionIdForUpdate($txId);

            if ($payment === null) {
                Log::warning('Webhook received for unknown transaction', [
                    'gateway'        => $gatewayIdentifier,
                    'transaction_id' => $txId,
                ]);

                return;
            }

            // Idempotent: if already paid, no-op
            if ($payment->isPaid()) {
                Log::info('Webhook received for already-paid payment (no-op)', [
                    'payment_id'     => $payment->id,
                    'transaction_id' => $txId,
                ]);

                return;
            }

            if ($result->status === 'paid') {
                $payment = $this->payments->markAsPaid($payment->id, $result->rawResponse);

                $order = $payment->order;

                if ($order === null) {
                    Log::critical('PaymentReceived: order not found for payment', [
                        'payment_id' => $payment->id,
                        'order_id'   => $payment->order_id,
                    ]);
                } else {
                    event(new PaymentReceived($payment, $order));
                }

                Log::info('Payment confirmed via webhook', [
                    'payment_id' => $payment->id,
                    'order_id'   => $payment->order_id,
                ]);

                return;
            }

            if ($result->status === 'failed') {
                $this->payments->markAsFailed($payment->id, $result->errorMessage ?? 'Payment failed');

                event(new PaymentFailed($payment->fresh(), $result->errorMessage ?? 'Payment failed'));

                Log::info('Payment failed via webhook', [
                    'payment_id' => $payment->id,
                    'order_id'   => $payment->order_id,
                ]);
            }
        });
    }

    private function findGatewayByMethod(string $method): PaymentGatewayInterface
    {
        foreach ($this->gateways as $gateway) {
            if ($gateway->supports($method)) {
                return $gateway;
            }
        }

        throw new \RuntimeException("No payment gateway found that supports method: {$method}");
    }

    private function findGatewayByIdentifier(string $identifier): PaymentGatewayInterface
    {
        foreach ($this->gateways as $gateway) {
            if ($gateway->identifier() === $identifier) {
                return $gateway;
            }
        }

        throw new \RuntimeException("No payment gateway found with identifier: {$identifier}");
    }
}
