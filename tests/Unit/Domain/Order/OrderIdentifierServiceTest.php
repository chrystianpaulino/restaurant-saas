<?php

namespace Tests\Unit\Domain\Order;

use App\Domain\Order\Repositories\OrderRepositoryInterface;
use App\Domain\Order\Services\OrderIdentifierService;
use Mockery;
use Tests\TestCase;

class OrderIdentifierServiceTest extends TestCase
{
    public function test_generates_first_identifier_of_day(): void
    {
        $repo = Mockery::mock(OrderRepositoryInterface::class);
        $repo->shouldReceive('getLastIdentifierSequence')->once()->andReturn(0);

        $service    = new OrderIdentifierService($repo);
        $identifier = $service->generate();

        $this->assertMatchesRegularExpression('/^[A-Z]-\d{3}$/', $identifier);
        $this->assertStringEndsWith('-001', $identifier);
        $this->assertStringStartsWith('A-', $identifier);
    }

    public function test_increments_sequence(): void
    {
        $repo = Mockery::mock(OrderRepositoryInterface::class);
        $repo->shouldReceive('getLastIdentifierSequence')->once()->andReturn(5);

        $service    = new OrderIdentifierService($repo);
        $identifier = $service->generate();

        $this->assertStringEndsWith('-006', $identifier);
    }

    public function test_cycles_letter_after_999(): void
    {
        $repo = Mockery::mock(OrderRepositoryInterface::class);
        $repo->shouldReceive('getLastIdentifierSequence')->once()->andReturn(999);

        $service    = new OrderIdentifierService($repo);
        $identifier = $service->generate();

        $this->assertEquals('B-001', $identifier);
    }

    public function test_does_not_use_ambiguous_letters(): void
    {
        // Letters O and I are excluded from PREFIX_CHARS
        $repo = Mockery::mock(OrderRepositoryInterface::class);
        $repo->shouldReceive('getLastIdentifierSequence')->andReturn(0);

        $service = new OrderIdentifierService($repo);

        // Generate many identifiers and ensure O and I never appear as prefix
        for ($i = 0; $i < 30; $i++) {
            $repo->shouldReceive('getLastIdentifierSequence')->andReturn($i * 999);
            $identifier = $service->generate();
            $prefix     = $identifier[0];
            $this->assertNotEquals('O', $prefix, 'Letter O should not be used as prefix');
            $this->assertNotEquals('I', $prefix, 'Letter I should not be used as prefix');
        }
    }
}
