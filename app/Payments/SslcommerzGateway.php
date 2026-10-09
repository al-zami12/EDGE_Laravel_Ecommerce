<?php

namespace App\Payments;

use App\Models\Order;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * SSLCOMMERZ hosted checkout.
 *
 * The callback is CSRF-exempt because it comes from SSLCOMMERZ rather than a
 * browser session, which means the POST body is attacker-controlled. Nothing
 * in that body is trusted: verify() takes only the val_id, asks the validation
 * API what really happened, and checks that answer against the stored order.
 */
final class SslcommerzGateway implements PaymentGateway
{
    private const SANDBOX_URL = 'https://sandbox.sslcommerz.com';

    private const LIVE_URL = 'https://securepay.sslcommerz.com';

    public function initiate(Order $order): PaymentRedirect
    {
        try {
            $response = $this->http()->asForm()->post($this->baseUrl().'/gwprocess/v4/api.php', [
            'store_id' => $this->storeId(),
            'store_passwd' => $this->storePassword(),
            'total_amount' => $this->majorUnits($order->total_cents),
            'currency' => config('payment.currency'),
            'tran_id' => self::transactionId($order),
            'success_url' => route('payment.callback'),
            'fail_url' => route('payment.callback'),
            'cancel_url' => route('payment.callback'),
            'ipn_url' => route('payment.callback'),
            'cus_name' => $order->shipping_name,
            'cus_email' => $order->user?->email ?? 'unknown@example.com',
            'cus_phone' => $order->shipping_phone,
            'cus_add1' => $order->shipping_address,
            'cus_city' => $order->shipping_city,
            'cus_country' => 'Bangladesh',
            'shipping_method' => 'NO',
            'num_of_item' => $order->items()->count(),
            'product_name' => 'Order #'.$order->id,
            'product_category' => 'general',
            'product_profile' => 'general',
            ]);
        } catch (ConnectionException|TransferException) {
            throw new PaymentFailedException('The payment gateway could not be reached. Please try again in a moment.');
        }

        $data = $response->json() ?? [];

        if (($data['status'] ?? null) !== 'SUCCESS' || empty($data['GatewayPageURL'])) {
            throw new PaymentFailedException(
                $data['failedreason'] ?? 'The payment gateway refused to open a session.'
            );
        }

        return new PaymentRedirect((string) $data['GatewayPageURL']);
    }

    public function verify(array $payload): PaymentResult
    {
        $validationId = $payload['val_id'] ?? null;

        // Without a validation id there is nothing to ask the gateway about,
        // so the payload is refused before any request is made.
        if (! is_string($validationId) || $validationId === '') {
            return new PaymentResult(
                false,
                isset($payload['tran_id']) ? self::orderIdFrom((string) $payload['tran_id']) : null,
                null,
                'The callback carried no validation id.',
            );
        }

        try {
            $response = $this->http()->get($this->baseUrl().'/validator/api/validationserverAPI.php', [
                'val_id' => $validationId,
                'store_id' => $this->storeId(),
                'store_passwd' => $this->storePassword(),
                'format' => 'json',
            ]);
        } catch (ConnectionException|TransferException) {
            return new PaymentResult(
                false,
                isset($payload['tran_id']) ? self::orderIdFrom((string) $payload['tran_id']) : null,
                null,
                'We could not confirm your payment with the gateway yet. If you were charged, it will show here shortly.',
                retryable: true,
            );
        }

        $data = $response->json() ?? [];

        $orderId = self::orderIdFrom((string) ($data['tran_id'] ?? $payload['tran_id'] ?? ''));
        $order = Order::query()->find($orderId);

        if ($order === null) {
            return new PaymentResult(false, $orderId ?: null, null, 'Unknown order.');
        }

        if (! in_array($data['status'] ?? '', ['VALID', 'VALIDATED'], true)) {
            return new PaymentResult(false, $order->id, null, 'The gateway did not validate this payment.');
        }

        $paidCents = (int) round(((float) ($data['amount'] ?? 0)) * 100);

        if ($paidCents !== $order->total_cents) {
            return new PaymentResult(false, $order->id, null, 'The amount paid does not match the order.');
        }

        if (($data['currency'] ?? '') !== config('payment.currency')) {
            return new PaymentResult(false, $order->id, null, 'The payment currency does not match the order.');
        }

        return new PaymentResult(
            true,
            $order->id,
            (string) ($data['bank_tran_id'] ?? $validationId),
        );
    }

    /**
     * SSLCOMMERZ expects a fresh tran_id for every payment session, so a retry
     * after a failed or cancelled attempt cannot reuse the bare order id. The
     * order id stays in front so the callback can find the order again.
     */
    public static function transactionId(Order $order): string
    {
        return $order->id.'-'.Str::upper(Str::random(8));
    }

    public static function orderIdFrom(string $transactionId): int
    {
        return (int) Str::before($transactionId, '-');
    }

    private function http(): PendingRequest
    {
        return Http::timeout(30)->connectTimeout(10);
    }

    private function baseUrl(): string
    {
        return config('payment.sslcommerz.sandbox') ? self::SANDBOX_URL : self::LIVE_URL;
    }

    private function storeId(): string
    {
        return (string) config('payment.sslcommerz.store_id');
    }

    private function storePassword(): string
    {
        return (string) config('payment.sslcommerz.store_password');
    }

    private function majorUnits(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
