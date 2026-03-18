<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending    = 'pending';
    case InProgress = 'in_progress';
    case Ready      = 'ready';
    case Delivered  = 'delivered';
    case Cancelled  = 'cancelled';

    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending    => [self::InProgress, self::Cancelled],
            self::InProgress => [self::Ready, self::Cancelled],
            self::Ready      => [self::Delivered],
            self::Delivered  => [],
            self::Cancelled  => [],
        };
    }

    public function canTransitionTo(self $new): bool
    {
        return in_array($new, $this->allowedTransitions(), true);
    }
}
