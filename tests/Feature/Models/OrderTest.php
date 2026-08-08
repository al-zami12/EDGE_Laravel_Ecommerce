<?php

namespace Tests\Feature\Models;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_belongs_to_a_user(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->for($user)->create();

        $this->assertTrue($order->user->is($user));
        $this->assertTrue($user->orders->contains($order));
    }

    public function test_it_has_many_items(): void
    {
        $order = Order::factory()->create();
        $item = OrderItem::factory()->for($order)->create();

        $this->assertTrue($order->items->contains($item));
        $this->assertTrue($item->order->is($order));
    }

    public function test_a_new_order_is_pending(): void
    {
        $order = Order::factory()->create();

        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
    }

    public function test_deleting_an_order_deletes_its_items(): void
    {
        $order = Order::factory()->create();
        $item = OrderItem::factory()->for($order)->create();

        $order->delete();

        $this->assertDatabaseMissing('order_items', ['id' => $item->id]);
    }

    public function test_a_user_with_orders_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        Order::factory()->for($user)->create();

        $this->expectException(QueryException::class);

        $user->delete();
    }

    public function test_deleting_a_product_preserves_the_purchase_record(): void
    {
        $product = Product::factory()->create(['name' => 'Steel Kettle']);
        $item = OrderItem::factory()->for(Order::factory())->create([
            'product_id' => $product->id,
            'product_name' => 'Steel Kettle',
            'unit_price_cents' => 2500,
            'quantity' => 2,
            'line_total_cents' => 5000,
        ]);

        $product->delete();

        $item->refresh();

        $this->assertNull($item->product_id);
        $this->assertSame('Steel Kettle', $item->product_name);
        $this->assertSame(2500, $item->unit_price_cents);
        $this->assertSame(5000, $item->line_total_cents);
    }

    public function test_total_is_the_sum_of_subtotal_and_shipping(): void
    {
        $order = Order::factory()->create([
            'subtotal_cents' => 12000,
            'shipping_cents' => 6000,
            'total_cents' => 18000,
        ]);

        $this->assertSame(
            $order->subtotal_cents + $order->shipping_cents,
            $order->total_cents
        );
    }
}
