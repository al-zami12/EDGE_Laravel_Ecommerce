<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Payments\FakeGateway;
use App\Payments\PaymentGateway;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The checkout path with the offline gateway bound, which is the default in
 * local and test environments.
 */
class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_the_fake_gateway_is_bound_in_tests(): void
    {
        $this->assertInstanceOf(FakeGateway::class, $this->app->make(PaymentGateway::class));
    }

    public function test_a_pending_order_offers_a_payment_link(): void
    {
        $order = Order::factory()->for($this->user)->create();

        $response = $this->get(route('orders.show', $order));

        $response->assertSee(route('payment.pay', $order));
    }

    public function test_a_paid_order_offers_no_payment_link(): void
    {
        $order = Order::factory()->for($this->user)->paid()->create();

        $response = $this->get(route('orders.show', $order));

        $response->assertDontSee(route('payment.pay', $order));
    }

    public function test_paying_redirects_to_the_gateway(): void
    {
        $order = Order::factory()->for($this->user)->create();

        $response = $this->get(route('payment.pay', $order));

        $response->assertRedirect(route('payment.fake', $order));
    }

    public function test_completing_payment_marks_the_order_paid(): void
    {
        $order = Order::factory()->for($this->user)->create(['total_cents' => 25000]);

        $this->post(route('payment.callback'), [
            'tran_id' => (string) $order->id,
            'status' => 'VALID',
            'amount' => '250.00',
            'currency' => 'BDT',
        ]);

        $order->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertNotNull($order->payment_ref);
    }

    public function test_a_failed_payment_marks_the_order_failed(): void
    {
        $order = Order::factory()->for($this->user)->create(['total_cents' => 25000]);

        $this->post(route('payment.callback'), [
            'tran_id' => (string) $order->id,
            'status' => 'FAILED',
            'amount' => '250.00',
            'currency' => 'BDT',
        ]);

        $this->assertSame(Order::STATUS_FAILED, $order->fresh()->status);
        $this->assertNull($order->fresh()->payment_ref);
    }

    /**
     * The amount is checked against the order, not taken from the callback.
     */
    public function test_a_callback_with_the_wrong_amount_does_not_mark_the_order_paid(): void
    {
        $order = Order::factory()->for($this->user)->create(['total_cents' => 25000]);

        $this->post(route('payment.callback'), [
            'tran_id' => (string) $order->id,
            'status' => 'VALID',
            'amount' => '1.00',
            'currency' => 'BDT',
        ]);

        $this->assertNotSame(Order::STATUS_PAID, $order->fresh()->status);
    }

    public function test_a_callback_in_the_wrong_currency_does_not_mark_the_order_paid(): void
    {
        $order = Order::factory()->for($this->user)->create(['total_cents' => 25000]);

        $this->post(route('payment.callback'), [
            'tran_id' => (string) $order->id,
            'status' => 'VALID',
            'amount' => '250.00',
            'currency' => 'USD',
        ]);

        $this->assertNotSame(Order::STATUS_PAID, $order->fresh()->status);
    }

    public function test_a_callback_for_an_unknown_order_is_rejected(): void
    {
        $response = $this->post(route('payment.callback'), [
            'tran_id' => '999999',
            'status' => 'VALID',
            'amount' => '250.00',
            'currency' => 'BDT',
        ]);

        $response->assertNotFound();
    }

    /**
     * The callback is CSRF-exempt because it arrives from the gateway rather
     * than a browser session.
     *
     * This asserts the registered exception directly: ValidateCsrfToken skips
     * itself while tests run, so posting to the route would pass whether or
     * not the exemption existed.
     */
    public function test_the_callback_is_exempt_from_csrf_verification(): void
    {
        // The middleware configuration in bootstrap/app.php is applied when the
        // HTTP kernel is resolved, so resolve it before reading the list back.
        $this->app->make(HttpKernel::class);

        $middleware = $this->app->make(ValidateCsrfToken::class);

        $this->assertContains('payment/callback', $middleware->getExcludedPaths());
    }

    public function test_an_already_paid_order_cannot_be_paid_again(): void
    {
        $order = Order::factory()->for($this->user)->paid()->create();
        $originalRef = $order->payment_ref;

        $response = $this->get(route('payment.pay', $order));

        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame($originalRef, $order->fresh()->payment_ref);
    }

    public function test_a_customer_cannot_pay_for_someone_elses_order(): void
    {
        $order = Order::factory()->create();

        $this->get(route('payment.pay', $order))->assertForbidden();
    }

    public function test_a_guest_is_redirected_from_the_payment_page(): void
    {
        $order = Order::factory()->create();

        $this->app->make('auth')->logout();

        $this->get(route('payment.pay', $order))->assertRedirect(route('login'));
    }
}
