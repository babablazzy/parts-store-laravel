<?php

namespace App\Data;

final readonly class PaymentInitialization
{
    public function __construct(public string $checkoutUrl) {}
}
