<?php

namespace App\Data;

use App\Enums\PaymentStatus;

/**
 * The gateway's server-side answer about one transaction. Never built from
 * browser-supplied values: only from a verification API response.
 */
final readonly class PaymentVerification
{
    /**
     * @param  array<string, mixed>  $raw  Sanitised gateway response (no card numbers).
     */
    public function __construct(
        public PaymentStatus $status,
        public ?string $reference,
        public ?string $transactionId = null,
        public ?string $amount = null,
        public ?string $currency = null,
        public ?string $paymentType = null,
        public ?string $failureReason = null,
        public array $raw = [],
    ) {}
}
