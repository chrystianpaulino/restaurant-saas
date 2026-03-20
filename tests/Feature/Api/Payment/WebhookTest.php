<?php

namespace Tests\Feature\Api\Payment;

use App\Support\Helpers\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        TenantContext::clear();
        parent::tearDown();
    }

    public function test_webhook_returns_200_for_valid_mercadopago_request(): void
    {
        // Sandbox mode: no signature validation required.
        // The webhook endpoint always returns 200 for stability (catches exceptions internally).
        $response = $this->postJson('/api/v1/webhooks/mercadopago', [
            'type'   => 'payment',
            'action' => 'payment.updated',
            'data'   => [
                'id' => 'SANDBOX-12345',
            ],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'ok');
    }

    public function test_webhook_returns_404_for_unknown_gateway(): void
    {
        // Route constraint only allows 'mercadopago|pagseguro', so unknown gateway returns 404
        $response = $this->postJson('/api/v1/webhooks/unknowngw', [
            'type' => 'payment',
            'data' => ['id' => '123'],
        ]);

        $response->assertStatus(404);
    }

    public function test_mercadopago_webhook_returns_200_even_when_transaction_not_found(): void
    {
        // Even when the transaction ID doesn't match any existing payment,
        // the webhook endpoint should still return 200 for stability.
        $response = $this->postJson('/api/v1/webhooks/mercadopago', [
            'type'   => 'payment',
            'action' => 'payment.updated',
            'data'   => [
                'id' => 'NONEXISTENT-TX-99999',
            ],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'ok');
    }
}
