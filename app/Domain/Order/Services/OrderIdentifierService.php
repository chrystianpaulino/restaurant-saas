<?php

namespace App\Domain\Order\Services;

use App\Domain\Order\Repositories\OrderRepositoryInterface;

class OrderIdentifierService
{
    /** Letters used as prefix — ambiguous chars O and I excluded */
    private const PREFIX_CHARS = 'ABCDEFGHJKLMNPQRSTUVWXYZ';

    public function __construct(
        private OrderRepositoryInterface $orders
    ) {}

    public function generate(): string
    {
        $lastSequence = $this->orders->getLastIdentifierSequence();
        $next         = $lastSequence + 1;

        // A-001 → A-999 → B-001 → ... (24 letters × 999 = ~24K orders/day per tenant)
        $prefixIndex = (int) (($next - 1) / 999) % strlen(self::PREFIX_CHARS);
        $prefix      = self::PREFIX_CHARS[$prefixIndex];
        $sequence    = (($next - 1) % 999) + 1;

        return sprintf('%s-%03d', $prefix, $sequence);
    }
}
