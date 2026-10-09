<?php

namespace App\Payments;

/**
 * The gateway's verdict on a callback, after the gateway has checked it
 * against its own records. Never a restatement of the callback payload.
 */
final class PaymentResult
{
    public function __construct(
        public readonly bool $successful,
        public readonly ?int $orderId = null,
        public readonly ?string $paymentRef = null,
        public readonly ?string $message = null,
        // True when the gateway could not be asked at all. The payment may
        // still have gone through, so the order must not be marked failed.
        public readonly bool $retryable = false,
    ) {}
}
