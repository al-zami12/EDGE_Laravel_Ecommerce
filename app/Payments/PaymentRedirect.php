<?php

namespace App\Payments;

/**
 * Where to send the customer to pay.
 */
final class PaymentRedirect
{
    public function __construct(public readonly string $url) {}
}
