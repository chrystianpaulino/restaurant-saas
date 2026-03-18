<?php

declare(strict_types=1);

namespace App\Domain\Payment\DTOs;

use Carbon\Carbon;

final class PaymentResultDTO
{
    public function __construct(
        public readonly string $status,
        public readonly ?string $gatewayTransactionId = null,
        public readonly ?string $pixQrCode = null,
        public readonly ?string $pixQrCodeBase64 = null,
        public readonly ?Carbon $pixExpiresAt = null,
        public readonly array $rawResponse = [],
        public readonly ?string $errorMessage = null,
    ) {}

    public static function success(
        string $status,
        ?string $gatewayTransactionId = null,
        ?string $pixQrCode = null,
        ?string $pixQrCodeBase64 = null,
        ?Carbon $pixExpiresAt = null,
        array $rawResponse = [],
    ): self {
        return new self(
            status: $status,
            gatewayTransactionId: $gatewayTransactionId,
            pixQrCode: $pixQrCode,
            pixQrCodeBase64: $pixQrCodeBase64,
            pixExpiresAt: $pixExpiresAt,
            rawResponse: $rawResponse,
        );
    }

    public static function failure(string $errorMessage, array $rawResponse = []): self
    {
        return new self(
            status: 'failed',
            rawResponse: $rawResponse,
            errorMessage: $errorMessage,
        );
    }
}
