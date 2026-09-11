<?php

namespace Tests\Feature;

use App\Exceptions\CartIsEmptyException;
use App\Exceptions\InsufficientStockException;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    private const SHIPPING = [
        'shipping_name' => 'Ayesha Rahman',
        'shipping_phone' => '01700000000',
        'shipping_address' => '12 Green Road',
        'shipping_city' => 'Dhaka',
    ];

    private function cart(): CartService
    {
        return $this->app->make(CartService::class);
    }

    private function orders(): OrderService
    {
        return $this->app->make(OrderService::class);
    }

    public function test_it_creates_a_pending_order_for_the_user(): void
    {
        $user = User::factory()->create();
        $this->cart()->add(Product::factory()->create(['price_cents' => 1000, 'stock' => 5]), 2);

        $order = $this->orders()->place($user, self::SHIPPING);

        $this->assertTrue($order->user->is($user));
        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertSame('Ayesha Rahman', $order->shipping_name);
    }

    public function test_it_writes_one_item_per_cart_line(): void
    {
        $user = User::factory()->create();
        $this->cart()->add(Product::factory()->create(['stock' => 5]), 1);
        $this->cart()->add(Product::factory()->create(['stock' => 5]), 1);

        $order = $this->orders()->place($user, self::SHIPPING);

        $this->assertCount(2, $order->items);
    }

    public function test_an_item_snapshots_the_name_and_unit_price(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'name' => 'Steel Kettle',
            'price_cents' => 1250,
            'stock' => 5,
        ]);
        $this->cart()->add($product, 2);

        $order = $this->orders()->place($user, self::SHIPPING);
        $item = $order->items->first();

        $this->assertSame('Steel Kettle', $item->product_name);
        $this->assertSame(1250, $item->unit_price_cents);
        $this->assertSame(2, $item->quantity);
        $this->assertSame(2500, $item->line_total_cents);
    }

    public function test_the_snapshot_survives_a_later_price_change(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price_cents' => 1250, 'stock' => 5]);
        $this->cart()->add($product, 1);
        $order = $this->orders()->place($user, self::SHIPPING);

        $product->update(['price_cents' => 9999, 'name' => 'Renamed']);

        $this->assertSame(1250, $order->items->first()->unit_price_cents);
        $this->assertSame(1250, $order->fresh()->total_cents - $order->shipping_cents);
    }

    public function test_the_total_is_the_subtotal_plus_flat_shipping(): void
    {
        $user = User::factory()->create();
        $this->cart()->add(Product::factory()->create(['price_cents' => 1000, 'stock' => 5]), 3);

        $order = $this->orders()->place($user, self::SHIPPING);

        $this->assertSame(3000, $order->subtotal_cents);
        $this->assertSame(config('shop.shipping_cents'), $order->shipping_cents);
        $this->assertSame(3000 + config('shop.shipping_cents'), $order->total_cents);
    }

    public function test_it_decrements_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5]);
        $this->cart()->add($product, 2);

        $this->orders()->place($user, self::SHIPPING);

        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_it_clears_the_cart(): void
    {
        $user = User::factory()->create();
        $this->cart()->add(Product::factory()->create(['stock' => 5]), 2);

        $this->orders()->place($user, self::SHIPPING);

        $this->assertTrue($this->cart()->isEmpty());
    }

    public function test_it_rejects_an_empty_cart(): void
    {
        $user = User::factory()->create();

        $this->expectException(CartIsEmptyException::class);

        $this->orders()->place($user, self::SHIPPING);
    }

    public function test_ordering_beyond_stock_fails(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Steel Kettle', 'stock' => 2]);
        $this->cart()->add($product, 3);

        $this->expectException(InsufficientStockException::class);

        $this->orders()->place($user, self::SHIPPING);
    }

    public function test_a_failed_order_writes_nothing(): void
    {
        $user = User::factory()->create();
        $ok = Product::factory()->create(['stock' => 5]);
        $short = Product::factory()->create(['stock' => 1]);
        $this->cart()->add($ok, 1);
        $this->cart()->add($short, 3);

        try {
            $this->orders()->place($user, self::SHIPPING);
        } catch (InsufficientStockException) {
            // expected
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertSame(5, $ok->fresh()->stock, 'stock must not move when the order fails');
        $this->assertFalse($this->cart()->isEmpty(), 'the cart must survive a failed order');
    }

    /**
     * Stock is re-read at placement time, so stock sold between adding to the
     * cart and checking out is caught rather than oversold.
     */
    public function test_stock_exhausted_after_the_cart_was_filled_fails(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5]);
        $this->cart()->add($product, 3);

        Product::query()->whereKey($product->id)->update(['stock' => 1]);

        $this->expectException(InsufficientStockException::class);

        $this->orders()->place($user, self::SHIPPING);
    }

    public function test_it_uses_the_database_price_not_a_stale_one(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price_cents' => 1000, 'stock' => 5]);
        $this->cart()->add($product, 2);

        Product::query()->whereKey($product->id)->update(['price_cents' => 1500]);

        $order = $this->orders()->place($user, self::SHIPPING);

        $this->assertSame(3000, $order->subtotal_cents);
    }
}
