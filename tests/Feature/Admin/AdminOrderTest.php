<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_the_index_lists_orders_from_every_customer(): void
    {
        Order::factory()->count(3)->create();

        $response = $this->get(route('admin.orders.index'));

        $response->assertOk();
        $this->assertCount(3, $response->viewData('orders'));
    }

    public function test_the_index_can_be_filtered_by_status(): void
    {
        Order::factory()->create();
        Order::factory()->paid()->create();

        $response = $this->get(route('admin.orders.index', ['status' => Order::STATUS_PAID]));

        $response->assertOk();
        $this->assertCount(1, $response->viewData('orders'));
    }

    public function test_an_admin_can_view_any_order(): void
    {
        $order = Order::factory()->create(['shipping_name' => 'Ayesha Rahman']);

        $response = $this->get(route('admin.orders.show', $order));

        $response->assertOk();
        $response->assertSee('Ayesha Rahman');
    }

    public function test_an_admin_can_advance_the_status(): void
    {
        $order = Order::factory()->paid()->create();

        $response = $this->patch(route('admin.orders.update', $order), [
            'status' => Order::STATUS_SHIPPED,
        ]);

        $response->assertRedirect(route('admin.orders.show', $order));
        $this->assertSame(Order::STATUS_SHIPPED, $order->fresh()->status);
    }

    public function test_an_unknown_status_is_rejected(): void
    {
        $order = Order::factory()->create();

        $response = $this->patch(route('admin.orders.update', $order), ['status' => 'refunded']);

        $response->assertSessionHasErrors('status');
        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
    }

    public function test_a_missing_status_is_rejected(): void
    {
        $order = Order::factory()->create();

        $response = $this->patch(route('admin.orders.update', $order), []);

        $response->assertSessionHasErrors('status');
    }

    /**
     * Status is the only thing an admin may change. Money is set once at
     * placement and is never editable afterwards.
     */
    public function test_submitted_totals_are_ignored_on_a_status_change(): void
    {
        $order = Order::factory()->create(['total_cents' => 50000]);

        $this->patch(route('admin.orders.update', $order), [
            'status' => Order::STATUS_SHIPPED,
            'total_cents' => 1,
            'subtotal_cents' => 1,
        ]);

        $this->assertSame(50000, $order->fresh()->total_cents);
    }
}
