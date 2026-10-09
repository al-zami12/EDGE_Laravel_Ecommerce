<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Payments\PaymentFailedException;
use App\Payments\SslcommerzGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The live gateway, driven against a faked HTTP client. No credentials and no
 * network are needed to prove the verification rules hold.
 */
class SslcommerzGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('payment.sslcommerz.store_id', 'teststore');
        config()->set('payment.sslcommerz.store_password', 'testpass');
        config()->set('payment.sslcommerz.sandbox', true);
    }

    private function gateway(): SslcommerzGateway
    {
        return $this->app->make(SslcommerzGateway::class);
    }

    public function test_initiate_returns_the_gateway_page_url(): void
    {
        Http::fake([
            '*/gwprocess/v4/api.php' => Http::response([
                'status' => 'SUCCESS',
                'GatewayPageURL' => 'https://sandbox.sslcommerz.com/pay/abc123',
            ]),
        ]);

        $order = Order::factory()->create(['total_cents' => 25000]);

        $redirect = $this->gateway()->initiate($order);

        $this->assertSame('https://sandbox.sslcommerz.com/pay/abc123', $redirect->url);
    }

    public function test_initiate_sends_the_order_total_in_major_units(): void
    {
        Http::fake([
            '*/gwprocess/v4/api.php' => Http::response([
                'status' => 'SUCCESS',
                'GatewayPageURL' => 'https://sandbox.sslcommerz.com/pay/abc123',
            ]),
        ]);

        $order = Order::factory()->create(['total_cents' => 25000]);

        $this->gateway()->initiate($order);

        Http::assertSent(function ($request) use ($order) {
            return $request['store_id'] === 'teststore'
                && $request['total_amount'] === '250.00'
                && $request['currency'] === 'BDT'
                && str_starts_with($request['tran_id'], $order->id.'-');
        });
    }

    /**
     * SSLCOMMERZ wants a unique tran_id per session, so paying again after a
     * failed attempt must not resend the one it already saw.
     */
    public function test_each_attempt_gets_a_fresh_transaction_id(): void
    {
        Http::fake([
            '*/gwprocess/v4/api.php' => Http::response([
                'status' => 'SUCCESS',
                'GatewayPageURL' => 'https://sandbox.sslcommerz.com/pay/abc123',
            ]),
        ]);

        $order = Order::factory()->create(['total_cents' => 25000]);

        $this->gateway()->initiate($order);
        $this->gateway()->initiate($order);

        $sent = Http::recorded()->map(fn ($pair) => $pair[0]['tran_id']);
        $this->assertCount(2, $sent->unique());
    }

    public function test_a_suffixed_transaction_id_resolves_to_its_order(): void
    {
        $order = Order::factory()->create(['total_cents' => 25000]);
        $tranId = $order->id.'-AB12CD34';

        Http::fake([
            '*/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALIDATED',
                'tran_id' => $tranId,
                'amount' => '250.00',
                'currency' => 'BDT',
                'bank_tran_id' => 'BANK-4242',
            ]),
        ]);

        $result = $this->gateway()->verify(['val_id' => 'VAL123', 'tran_id' => $tranId]);

        $this->assertTrue($result->successful);
        $this->assertSame($order->id, $result->orderId);
    }

    public function test_an_unreachable_gateway_fails_initiate_cleanly(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection timed out'));

        $this->expectException(PaymentFailedException::class);
        $this->expectExceptionMessage('could not be reached');

        $this->gateway()->initiate(Order::factory()->create());
    }

    /**
     * If validation cannot be reached the customer may still have paid, so
     * the order stays as it was. SSLCOMMERZ's IPN retries settle it later.
     */
    public function test_an_unreachable_validation_api_leaves_the_order_untouched(): void
    {
        $this->app->bind(\App\Payments\PaymentGateway::class, SslcommerzGateway::class);
        Http::fake(fn () => throw new ConnectionException('Connection timed out'));

        $order = Order::factory()->create(['total_cents' => 25000]);

        $this->post(route('payment.callback'), ['val_id' => 'VAL123', 'tran_id' => $order->id.'-AB12CD34'])
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
    }

    /**
     * A cancelled payment posts back with no val_id. The order is found from
     * the suffixed tran_id and marked failed, so the customer can try again.
     */
    public function test_a_cancelled_payment_marks_the_order_failed(): void
    {
        $this->app->bind(\App\Payments\PaymentGateway::class, SslcommerzGateway::class);
        Http::fake();

        $order = Order::factory()->create(['total_cents' => 25000]);

        $this->post(route('payment.callback'), ['tran_id' => $order->id.'-AB12CD34', 'status' => 'CANCELLED']);

        $this->assertSame(Order::STATUS_FAILED, $order->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_initiate_fails_when_the_gateway_rejects_the_session(): void
    {
        Http::fake([
            '*/gwprocess/v4/api.php' => Http::response([
                'status' => 'FAILED',
                'failedreason' => 'Invalid store credentials',
            ]),
        ]);

        $this->expectException(PaymentFailedException::class);

        $this->gateway()->initiate(Order::factory()->create());
    }

    public function test_verify_confirms_a_valid_payment_against_the_validation_api(): void
    {
        $order = Order::factory()->create(['total_cents' => 25000]);

        Http::fake([
            '*/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALID',
                'tran_id' => (string) $order->id,
                'amount' => '250.00',
                'currency' => 'BDT',
                'bank_tran_id' => 'BANK-9911',
            ]),
        ]);

        $result = $this->gateway()->verify(['val_id' => 'VAL123', 'tran_id' => (string) $order->id]);

        $this->assertTrue($result->successful);
        $this->assertSame($order->id, $result->orderId);
        $this->assertSame('BANK-9911', $result->paymentRef);
    }

    /**
     * The callback payload is attacker-controlled. Only the validation API's
     * answer counts, and it has to match the order we stored.
     */
    public function test_verify_rejects_a_mismatched_amount(): void
    {
        $order = Order::factory()->create(['total_cents' => 25000]);

        Http::fake([
            '*/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALID',
                'tran_id' => (string) $order->id,
                'amount' => '1.00',
                'currency' => 'BDT',
                'bank_tran_id' => 'BANK-9911',
            ]),
        ]);

        $result = $this->gateway()->verify(['val_id' => 'VAL123', 'tran_id' => (string) $order->id]);

        $this->assertFalse($result->successful);
    }

    public function test_verify_rejects_a_mismatched_currency(): void
    {
        $order = Order::factory()->create(['total_cents' => 25000]);

        Http::fake([
            '*/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALID',
                'tran_id' => (string) $order->id,
                'amount' => '250.00',
                'currency' => 'USD',
                'bank_tran_id' => 'BANK-9911',
            ]),
        ]);

        $result = $this->gateway()->verify(['val_id' => 'VAL123', 'tran_id' => (string) $order->id]);

        $this->assertFalse($result->successful);
    }

    public function test_verify_rejects_a_status_that_is_not_valid(): void
    {
        $order = Order::factory()->create(['total_cents' => 25000]);

        Http::fake([
            '*/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'FAILED',
                'tran_id' => (string) $order->id,
                'amount' => '250.00',
                'currency' => 'BDT',
            ]),
        ]);

        $result = $this->gateway()->verify(['val_id' => 'VAL123', 'tran_id' => (string) $order->id]);

        $this->assertFalse($result->successful);
    }

    /**
     * Without a val_id there is nothing to validate, so the payload is refused
     * before any request is made.
     */
    public function test_verify_refuses_a_payload_with_no_validation_id(): void
    {
        Http::fake();

        $result = $this->gateway()->verify(['tran_id' => '1', 'status' => 'VALID']);

        $this->assertFalse($result->successful);
        Http::assertNothingSent();
    }

    public function test_verify_rejects_an_unknown_order(): void
    {
        Http::fake([
            '*/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALID',
                'tran_id' => '999999',
                'amount' => '250.00',
                'currency' => 'BDT',
            ]),
        ]);

        $result = $this->gateway()->verify(['val_id' => 'VAL123', 'tran_id' => '999999']);

        $this->assertFalse($result->successful);
    }

    public function test_a_verified_callback_marks_the_order_paid(): void
    {
        $this->app->bind(\App\Payments\PaymentGateway::class, SslcommerzGateway::class);

        $order = Order::factory()->create(['total_cents' => 25000]);

        Http::fake([
            '*/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'VALID',
                'tran_id' => (string) $order->id,
                'amount' => '250.00',
                'currency' => 'BDT',
                'bank_tran_id' => 'BANK-9911',
            ]),
        ]);

        $this->post(route('payment.callback'), ['val_id' => 'VAL123', 'tran_id' => (string) $order->id]);

        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
        $this->assertSame('BANK-9911', $order->fresh()->payment_ref);
    }

    /**
     * A forged callback carries a plausible payload but cannot survive the
     * validation call.
     */
    public function test_an_unverified_callback_does_not_mark_the_order_paid(): void
    {
        $this->app->bind(\App\Payments\PaymentGateway::class, SslcommerzGateway::class);

        $order = Order::factory()->create(['total_cents' => 25000]);

        Http::fake([
            '*/validator/api/validationserverAPI.php*' => Http::response([
                'status' => 'INVALID_TRANSACTION',
            ]),
        ]);

        $this->post(route('payment.callback'), [
            'val_id' => 'FORGED',
            'tran_id' => (string) $order->id,
            'status' => 'VALID',
            'amount' => '250.00',
        ]);

        $this->assertNotSame(Order::STATUS_PAID, $order->fresh()->status);
        $this->assertNull($order->fresh()->payment_ref);
    }
}
