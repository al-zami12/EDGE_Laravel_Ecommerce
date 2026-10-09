<?php

namespace App\Payments;

use App\Models\Order;
use Illuminate\Support\Str;

/**
 * An offline gateway so checkout stays fully testable without credentials or
 * a network. Bound by default in local and test environments.
 *
 * It still performs the amount and currency checks the real gateway performs,
 * so the callback handling exercised in tests is the same code path used in
 * production.
 */
final class FakeGateway implements PaymentGateway
{
    public function initiate(Order $order): PaymentRedirect
    {
        return new PaymentRedirect(route('payment.fake', $order));
    }

    public function verify(array $payload): PaymentResult
    {
        $orderId = (int) ($payload['tran_id'] ?? 0);
        $order = Order::query()->find($orderId);

        if ($order === null) {
            return new PaymentResult(false, $orderId ?: null, null, 'Unknown order.');
        }

        $amountCents = (int) round(((float) ($payload['amount'] ?? 0)) * 100);

        if (($payload['status'] ?? '') !== 'VALID') {
            return new PaymentResult(false, $order->id, null, 'The payment was not completed.');
        }

        if ($amountCents !== $order->total_cents) {
            return new PaymentResult(false, $order->id, null, 'The amount paid does not match the order.');
        }

        if (($payload['currency'] ?? '') !== config('payment.currency')) {
            return new PaymentResult(false, $order->id, null, 'The payment currency does not match the order.');
        }

        return new PaymentResult(true, $order->id, 'FAKE-'.Str::upper(Str::random(10)));
    }
}
