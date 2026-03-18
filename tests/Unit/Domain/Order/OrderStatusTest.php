<?php

namespace Tests\Unit\Domain\Order;

use App\Enums\OrderStatus;
use Tests\TestCase;

class OrderStatusTest extends TestCase
{
    public function test_valid_transitions(): void
    {
        $this->assertTrue(OrderStatus::Pending->canTransitionTo(OrderStatus::InProgress));
        $this->assertTrue(OrderStatus::Pending->canTransitionTo(OrderStatus::Cancelled));
        $this->assertTrue(OrderStatus::InProgress->canTransitionTo(OrderStatus::Ready));
        $this->assertTrue(OrderStatus::InProgress->canTransitionTo(OrderStatus::Cancelled));
        $this->assertTrue(OrderStatus::Ready->canTransitionTo(OrderStatus::Delivered));
    }

    public function test_invalid_transitions(): void
    {
        $this->assertFalse(OrderStatus::Pending->canTransitionTo(OrderStatus::Ready));
        $this->assertFalse(OrderStatus::Pending->canTransitionTo(OrderStatus::Delivered));
        $this->assertFalse(OrderStatus::Ready->canTransitionTo(OrderStatus::Pending));
        $this->assertFalse(OrderStatus::Ready->canTransitionTo(OrderStatus::Cancelled));
        $this->assertFalse(OrderStatus::Delivered->canTransitionTo(OrderStatus::Cancelled));
        $this->assertFalse(OrderStatus::Cancelled->canTransitionTo(OrderStatus::Pending));
    }

    public function test_terminal_statuses_have_no_transitions(): void
    {
        $this->assertEmpty(OrderStatus::Delivered->allowedTransitions());
        $this->assertEmpty(OrderStatus::Cancelled->allowedTransitions());
    }
}
