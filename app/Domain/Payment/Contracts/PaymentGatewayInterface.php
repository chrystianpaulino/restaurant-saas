<?php

declare(strict_types=1);

namespace App\Domain\Payment\Contracts;

use App\Domain\Payment\DTOs\InitiatePaymentDTO;
use App\Domain\Payment\DTOs\PaymentResultDTO;

interface PaymentGatewayInterface
{
    public function initiate(InitiatePaymentDTO $dto): PaymentResultDTO;

    public function queryStatus(string $gatewayTransactionId): PaymentResultDTO;

    public function processWebhook(array $payload): PaymentResultDTO;

    public function supports(string $method): bool;

    public function identifier(): string;
}
