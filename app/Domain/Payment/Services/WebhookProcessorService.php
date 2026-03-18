<?php

declare(strict_types=1);

namespace App\Domain\Payment\Services;

use App\Domain\Payment\Gateways\MercadoPagoPixGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookProcessorService
{
    private const GATEWAY_MAP = [
        'mercadopago' => 'pix_mercadopago',
    ];

    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly ?MercadoPagoPixGateway $mercadoPagoGateway = null,
    ) {}

    public function process(string $gateway, Request $request): void
    {
        $gatewayIdentifier = self::GATEWAY_MAP[$gateway] ?? $gateway;

        $this->validateSignature($gateway, $request);

        $payload = $request->all();

        Log::info('Webhook received', [
            'gateway'        => $gatewayIdentifier,
            'event_type'     => $payload['type'] ?? 'unknown',
            'transaction_id' => $payload['data']['id'] ?? null,
        ]);

        $this->paymentService->processWebhook($gatewayIdentifier, $payload);
    }

    private function validateSignature(string $gateway, Request $request): void
    {
        if ($gateway === 'mercadopago' && $this->mercadoPagoGateway !== null) {
            $xSignature = $request->header('X-Signature', '');
            $xRequestId = $request->header('X-Request-Id', '');
            $dataId     = $request->input('data.id', '');

            if (! $this->mercadoPagoGateway->validateWebhookSignature($xSignature, $xRequestId, (string) $dataId)) {
                Log::warning('Webhook signature validation failed', [
                    'gateway' => $gateway,
                ]);

                abort(401, 'Invalid webhook signature');
            }
        }
    }
}
