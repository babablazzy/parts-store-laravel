<?php

namespace App\Data;

final readonly class GatewayRefund
{
    public function __construct(public string $status, public ?string $refundId = null, public ?string $message = null) {}
}
