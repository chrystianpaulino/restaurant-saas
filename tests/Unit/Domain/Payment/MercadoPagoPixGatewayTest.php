<?php

namespace Tests\Unit\Domain\Payment;

use App\Domain\Payment\DTOs\InitiatePaymentDTO;
use App\Domain\Payment\DTOs\PaymentResultDTO;
use App\Domain\Payment\Gateways\MercadoPagoPixGateway;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MercadoPagoPixGatewayTest extends TestCase
{
    public function test_initiate_returns_sandbox_response_when_no_token(): void
    {
        $gateway = new MercadoPagoPixGateway(
            accessToken: '',
            webhookSecret: '',
        );

        $dto = new InitiatePaymentDTO(
            orderId: 1,
            tenantId: 1,
            amount: '50.00',
            method: 'pix',
            customerName: 'John Doe',
            description: 'Order #1',
        );

        $result = $gateway->initiate($dto);

        $this->assertEquals('pending', $result->status);
        $this->assertNotNull($result->gatewayTransactionId);
        $this->assertStringStartsWith('sandbox_', $result->gatewayTransactionId);
        $this->assertNotNull($result->pixQrCode);
        $this->assertNotNull($result->pixQrCodeBase64);
        $this->assertNotNull($result->pixExpiresAt);
        $this->assertNull($result->errorMessage);
        $this->assertTrue($result->rawResponse['sandbox']);
    }

    public function test_initiate_returns_sandbox_response_when_test_sandbox_token(): void
    {
        $gateway = new MercadoPagoPixGateway(
            accessToken: 'TEST-SANDBOX-12345',
            webhookSecret: '',
        );

        $dto = new InitiatePaymentDTO(
            orderId: 2,
            tenantId: 1,
            amount: '100.00',
            method: 'pix',
            customerName: 'Jane Doe',
            description: 'Order #2',
        );

        $result = $gateway->initiate($dto);

        $this->assertEquals('pending', $result->status);
        $this->assertStringStartsWith('sandbox_', $result->gatewayTransactionId);
    }

    public function test_validate_webhook_signature_returns_true_in_sandbox(): void
    {
        $gateway = new MercadoPagoPixGateway(
            accessToken: '',
            webhookSecret: 'some-secret',
        );

        $result = $gateway->validateWebhookSignature(
            xSignature: 'ts=1234567890,v1=invalid_hash',
            xRequestId: 'req-123',
            dataId: '12345',
        );

        $this->assertTrue($result);
    }

    public function test_validate_webhook_signature_rejects_invalid_hmac(): void
    {
        $gateway = new MercadoPagoPixGateway(
            accessToken: 'REAL-TOKEN-NOT-SANDBOX',
            webhookSecret: 'my-webhook-secret',
        );

        $result = $gateway->validateWebhookSignature(
            xSignature: 'ts=1700000000,v1=tampered_hash_value',
            xRequestId: 'req-456',
            dataId: '67890',
        );

        $this->assertFalse($result);
    }

    public function test_validate_webhook_signature_accepts_valid_hmac(): void
    {
        $secret    = 'my-webhook-secret';
        $dataId    = '12345';
        $requestId = 'req-789';
        $ts        = '1700000000';

        $manifest = "id:{$dataId};request-id:{$requestId};ts:{$ts};";
        $validHash = hash_hmac('sha256', $manifest, $secret);

        $gateway = new MercadoPagoPixGateway(
            accessToken: 'REAL-TOKEN-NOT-SANDBOX',
            webhookSecret: $secret,
        );

        $result = $gateway->validateWebhookSignature(
            xSignature: "ts={$ts},v1={$validHash}",
            xRequestId: $requestId,
            dataId: $dataId,
        );

        $this->assertTrue($result);
    }

    public function test_process_webhook_extracts_transaction_id(): void
    {
        Http::fake([
            'api.mercadopago.com/v1/payments/777888' => Http::response([
                'id'     => 777888,
                'status' => 'approved',
            ]),
        ]);

        $gateway = new MercadoPagoPixGateway(
            accessToken: 'REAL-TOKEN-NOT-SANDBOX',
            webhookSecret: 'secret',
        );

        $result = $gateway->processWebhook([
            'type'   => 'payment',
            'action' => 'payment.updated',
            'data'   => ['id' => 777888],
        ]);

        $this->assertEquals('paid', $result->status);
        $this->assertEquals('777888', $result->gatewayTransactionId);
        $this->assertNull($result->errorMessage);
    }

    public function test_process_webhook_returns_failure_for_missing_data_id(): void
    {
        $gateway = new MercadoPagoPixGateway(
            accessToken: 'REAL-TOKEN-NOT-SANDBOX',
            webhookSecret: 'secret',
        );

        $result = $gateway->processWebhook([
            'type'   => 'payment',
            'action' => 'payment.updated',
        ]);

        $this->assertEquals('failed', $result->status);
        $this->assertNotNull($result->errorMessage);
        $this->assertStringContainsString('Missing payment ID', $result->errorMessage);
    }

    public function test_validate_webhook_rejects_when_no_secret_configured(): void
    {
        $gateway = new MercadoPagoPixGateway(
            accessToken: 'REAL-TOKEN-NOT-SANDBOX',
            webhookSecret: '',
        );

        $result = $gateway->validateWebhookSignature(
            xSignature: 'ts=123,v1=somehash',
            xRequestId: 'req-1',
            dataId: '1',
        );

        $this->assertFalse($result);
    }

    public function test_supports_returns_true_for_pix(): void
    {
        $gateway = new MercadoPagoPixGateway(
            accessToken: '',
            webhookSecret: '',
        );

        $this->assertTrue($gateway->supports('pix'));
        $this->assertFalse($gateway->supports('credit_card'));
        $this->assertFalse($gateway->supports('boleto'));
    }

    public function test_identifier_returns_pix_mercadopago(): void
    {
        $gateway = new MercadoPagoPixGateway(
            accessToken: '',
            webhookSecret: '',
        );

        $this->assertEquals('pix_mercadopago', $gateway->identifier());
    }
}
