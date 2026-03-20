<?php

namespace Tests\Feature\Api\Middleware;

use App\Support\Helpers\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResolveTenantTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        TenantContext::clear();
        parent::tearDown();
    }

    public function test_unknown_subdomain_returns_404(): void
    {
        $response = $this->getJson('http://nonexistent-slug.app.test/api/v1/kiosk/menu');

        $response->assertStatus(404);
    }

    public function test_request_without_subdomain_returns_404(): void
    {
        // Bare domain with no subdomain slug
        $response = $this->getJson('http://app.test/api/v1/kiosk/menu');

        $response->assertStatus(404);
    }
}
