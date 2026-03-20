<?php

declare(strict_types=1);

namespace App\Domain\Payment\Gateways;

use App\Domain\Payment\Contracts\PaymentGatewayInterface;
use App\Domain\Payment\DTOs\InitiatePaymentDTO;
use App\Domain\Payment\DTOs\PaymentResultDTO;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MercadoPagoPixGateway implements PaymentGatewayInterface
{
    private const BASE_URL = 'https://api.mercadopago.com';

    /**
     * Minimal 1x1 transparent PNG encoded in base64 (placeholder for sandbox).
     */
    private const SANDBOX_QR_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    public function __construct(
        private readonly string $accessToken,
        private readonly string $webhookSecret,
    ) {}

    public function supports(string $method): bool
    {
        return $method === 'pix';
    }

    public function identifier(): string
    {
        return 'pix_mercadopago';
    }

    public function initiate(InitiatePaymentDTO $dto): PaymentResultDTO
    {
        if ($this->isSandbox()) {
            return $this->sandboxInitiate($dto);
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(15)
                ->post(self::BASE_URL . '/v1/payments', [
                    'transaction_amount' => (float) $dto->amount,
                    'description'        => $dto->description,
                    'payment_method_id'  => 'pix',
                    'payer'              => [
                        'first_name' => $dto->customerName,
                        'email'      => "order_{$dto->orderId}_{$dto->tenantId}@noreply.kiosk.local",
                    ],
                ]);

            if ($response->failed()) {
                Log::error('MercadoPago PIX initiation failed', [
                    'status'   => $response->status(),
                    'body'     => $response->json(),
                    'order_id' => $dto->orderId,
                ]);

                return PaymentResultDTO::failure(
                    errorMessage: 'Gateway returned HTTP ' . $response->status(),
                    rawResponse: $response->json() ?? [],
                );
            }

            $body = $response->json();
            $pixData = $body['point_of_interaction']['transaction_data'] ?? [];

            return PaymentResultDTO::success(
                status: $this->mapMercadoPagoStatus($body['status'] ?? 'pending'),
                gatewayTransactionId: (string) ($body['id'] ?? ''),
                pixQrCode: $pixData['qr_code'] ?? null,
                pixQrCodeBase64: $pixData['qr_code_base64'] ?? null,
                pixExpiresAt: isset($body['date_of_expiration'])
                    ? Carbon::parse($body['date_of_expiration'])
                    : now()->addMinutes(30),
                rawResponse: $body,
            );
        } catch (\Throwable $e) {
            Log::error('MercadoPago PIX initiation exception', [
                'error'    => $e->getMessage(),
                'order_id' => $dto->orderId,
            ]);

            return PaymentResultDTO::failure(
                errorMessage: $e->getMessage(),
            );
        }
    }

    public function queryStatus(string $gatewayTransactionId): PaymentResultDTO
    {
        if ($this->isSandbox()) {
            return $this->sandboxQueryStatus($gatewayTransactionId);
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->timeout(10)
                ->get(self::BASE_URL . '/v1/payments/' . $gatewayTransactionId);

            if ($response->failed()) {
                Log::error('MercadoPago status query failed', [
                    'status'         => $response->status(),
                    'transaction_id' => $gatewayTransactionId,
                ]);

                return PaymentResultDTO::failure(
                    errorMessage: 'Gateway returned HTTP ' . $response->status(),
                    rawResponse: $response->json() ?? [],
                );
            }

            $body = $response->json();

            return PaymentResultDTO::success(
                status: $this->mapMercadoPagoStatus($body['status'] ?? 'pending'),
                gatewayTransactionId: (string) ($body['id'] ?? $gatewayTransactionId),
                rawResponse: $body,
            );
        } catch (\Throwable $e) {
            Log::error('MercadoPago status query exception', [
                'error'          => $e->getMessage(),
                'transaction_id' => $gatewayTransactionId,
            ]);

            return PaymentResultDTO::failure(
                errorMessage: $e->getMessage(),
            );
        }
    }

    public function processWebhook(array $payload): PaymentResultDTO
    {
        $paymentId = $payload['data']['id'] ?? null;

        if ($paymentId === null) {
            return PaymentResultDTO::failure(
                errorMessage: 'Missing payment ID in webhook payload',
                rawResponse: $payload,
            );
        }

        return $this->queryStatus((string) $paymentId);
    }

    public function validateWebhookSignature(string $xSignature, string $xRequestId, string $dataId): bool
    {
        if ($this->isSandbox()) {
            return true;
        }

        if (empty($this->webhookSecret)) {
            Log::warning('MercadoPago webhook secret not configured - rejecting webhook');

            return false;
        }

        // MercadoPago signature format: "ts=<timestamp>,v1=<hash>"
        $parts = [];
        foreach (explode(',', $xSignature) as $segment) {
            [$key, $value] = explode('=', $segment, 2);
            $parts[trim($key)] = trim($value);
        }

        $ts = $parts['ts'] ?? '';
        $v1 = $parts['v1'] ?? '';

        $manifest = "id:{$dataId};request-id:{$xRequestId};ts:{$ts};";
        $computed = hash_hmac('sha256', $manifest, $this->webhookSecret);

        return hash_equals($computed, $v1);
    }

    private function isSandbox(): bool
    {
        return empty($this->accessToken)
            || str_starts_with($this->accessToken, 'TEST-');
    }

    private function sandboxInitiate(InitiatePaymentDTO $dto): PaymentResultDTO
    {
        $fakeId = 'sandbox_' . Str::random(16);
        $fakeQrCode = '00020126580014br.gov.bcb.pix0136sandbox-' . Str::uuid()->toString() . '5204000053039865802BR5913SANDBOX6009SAO PAULO62070503***6304';

        Log::info('MercadoPago sandbox: PIX payment initiated', [
            'order_id'       => $dto->orderId,
            'transaction_id' => $fakeId,
        ]);

        return PaymentResultDTO::success(
            status: 'pending',
            gatewayTransactionId: $fakeId,
            pixQrCode: $fakeQrCode,
            pixQrCodeBase64: self::SANDBOX_QR_BASE64,
            pixExpiresAt: now()->addMinutes(30),
            rawResponse: [
                'sandbox'        => true,
                'id'             => $fakeId,
                'status'         => 'pending',
                'payment_method' => 'pix',
            ],
        );
    }

    private function sandboxQueryStatus(string $gatewayTransactionId): PaymentResultDTO
    {
        Log::info('MercadoPago sandbox: simulating paid status', [
            'transaction_id' => $gatewayTransactionId,
        ]);

        return PaymentResultDTO::success(
            status: 'paid',
            gatewayTransactionId: $gatewayTransactionId,
            rawResponse: [
                'sandbox' => true,
                'id'      => $gatewayTransactionId,
                'status'  => 'approved',
            ],
        );
    }

    private function mapMercadoPagoStatus(string $gatewayStatus): string
    {
        return match ($gatewayStatus) {
            'approved'             => 'paid',
            'pending', 'in_process' => 'pending',
            'rejected', 'cancelled' => 'failed',
            default                => 'pending',
        };
    }
}
