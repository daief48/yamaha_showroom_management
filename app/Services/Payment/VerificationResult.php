<?php

namespace App\Services\Payment;

use App\Models\Payment;

final class VerificationResult
{
    public function __construct(
        public readonly bool $valid,
        public readonly ?Payment $payment = null,
        public readonly array $response = [],
        public readonly ?string $reason = null,
        public readonly ?string $valId = null,
    ) {
    }

    public static function invalid(string $reason, ?Payment $payment = null, array $response = []): self
    {
        return new self(false, $payment, $response, $reason);
    }
}
