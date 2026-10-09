<?php

namespace App\Payments;

use App\Models\Order;

interface PaymentGateway
{
    /**
     * Open a payment session and return where to send the customer.
     *
     * @throws PaymentFailedException
     */
    public function initiate(Order $order): PaymentRedirect;

    /**
     * Decide whether a callback represents a real, matching payment.
     *
     * @param  array<string, mixed>  $payload  Attacker-controlled request data.
     */
    public function verify(array $payload): PaymentResult;
}
