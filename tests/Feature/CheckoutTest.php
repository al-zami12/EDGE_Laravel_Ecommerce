<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private const SHIPPING = [
        'shipping_name' => 'Ayesha Rahman',
        'shipping_phone' => '01700000000',
        'shipping_address' => '12 Green Road',
        'shipping_city' => 'Dhaka',
    ];

    private function fillCart(int $quantity = 2, int $stock = 10, int $priceCents = 1000): Product
    {
        $product = Product::factory()->create(['stock' => $stock, 'price_cents' => $priceCents]);
        $this->post(route('cart.store', $product), ['quantity' => $quantity]);

        return $product;
    }

    public function test_a_guest_is_redirected_from_the_checkout_form(): void
    {
        $response = $this->get(route('checkout.show'));

        $response->assertRedirect(route('login'));
    }

    public function test_a_guest_cannot_place_an_order(): void
    {
        $response = $this->post(route('checkout.store'), self::SHIPPING);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_a_signed_in_customer_sees_the_checkout_form(): void
    {
        $this->actingAs(User::factory()->create());
        $this->fillCart();

        $response = $this->get(route('checkout.show'));

        $response->assertOk();
        $this->assertSame(2000, $response->viewData('subtotalCents'));
    }

    public function test_checking_out_with_an_empty_cart_redirects_to_the_cart(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get(route('checkout.show'));

        $response->assertRedirect(route('cart.index'));
    }

    public function test_placing_an_order_creates_it_and_redirects_to_the_confirmation(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->fillCart(quantity: 2, priceCents: 1000);

        $response = $this->post(route('checkout.store'), self::SHIPPING);

        $order = Order::query()->sole();
        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame(2000, $order->subtotal_cents);
        $this->assertSame(Order::STATUS_PENDING, $order->status);
    }

    public function test_placing_an_order_empties_the_cart(): void
    {
        $this->actingAs(User::factory()->create());
        $this->fillCart();

        $this->post(route('checkout.store'), self::SHIPPING);

        $this->assertCount(0, $this->get(route('cart.index'))->viewData('lines'));
    }

    public function test_missing_shipping_details_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $this->fillCart();

        $response = $this->post(route('checkout.store'), []);

        $response->assertSessionHasErrors([
            'shipping_name', 'shipping_phone', 'shipping_address', 'shipping_city',
        ]);
        $this->assertDatabaseCount('orders', 0);
    }

    /**
     * Totals are never accepted from the request; they are computed from the
     * database at placement time.
     */
    public function test_submitted_totals_are_ignored(): void
    {
        $this->actingAs(User::factory()->create());
        $this->fillCart(quantity: 2, priceCents: 1000);

        $this->post(route('checkout.store'), self::SHIPPING + [
            'subtotal_cents' => 1,
            'total_cents' => 1,
            'shipping_cents' => 0,
            'status' => Order::STATUS_PAID,
        ]);

        $order = Order::query()->sole();
        $this->assertSame(2000, $order->subtotal_cents);
        $this->assertSame(config('shop.shipping_cents'), $order->shipping_cents);
        $this->assertSame(2000 + config('shop.shipping_cents'), $order->total_cents);
        $this->assertSame(Order::STATUS_PENDING, $order->status);
    }

    public function test_ordering_beyond_stock_returns_to_the_cart_and_writes_nothing(): void
    {
        $this->actingAs(User::factory()->create());
        $product = $this->fillCart(quantity: 3, stock: 10);

        Product::query()->whereKey($product->id)->update(['stock' => 1]);

        $response = $this->post(route('checkout.store'), self::SHIPPING);

        $response->assertRedirect(route('cart.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_a_customer_can_view_their_own_order(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->fillCart();
        $this->post(route('checkout.store'), self::SHIPPING);

        $response = $this->get(route('orders.show', Order::query()->sole()));

        $response->assertOk();
        $response->assertSee('Ayesha Rahman');
    }

    public function test_a_customer_cannot_view_someone_elses_order(): void
    {
        $this->actingAs(User::factory()->create());
        $this->fillCart();
        $this->post(route('checkout.store'), self::SHIPPING);
        $order = Order::query()->sole();

        $this->actingAs(User::factory()->create());

        $this->get(route('orders.show', $order))->assertForbidden();
    }

    public function test_a_customer_sees_their_order_history(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->fillCart();
        $this->post(route('checkout.store'), self::SHIPPING);

        $response = $this->get(route('orders.index'));

        $response->assertOk();
        $this->assertCount(1, $response->viewData('orders'));
    }

    public function test_the_order_history_excludes_other_customers_orders(): void
    {
        $this->actingAs(User::factory()->create());
        $this->fillCart();
        $this->post(route('checkout.store'), self::SHIPPING);

        $this->actingAs(User::factory()->create());

        $this->assertCount(0, $this->get(route('orders.index'))->viewData('orders'));
    }
}
