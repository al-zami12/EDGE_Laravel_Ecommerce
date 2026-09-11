<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Every admin route, as [method, url]. Built in the test body because the
     * model-bound routes need rows that a data provider cannot create.
     *
     * @return array<int, array{0: string, 1: string}>
     */
    private function adminRoutes(): array
    {
        $product = Product::factory()->create();
        $category = Category::factory()->create();
        $order = Order::factory()->create();

        return [
            ['get', route('admin.dashboard')],
            ['get', route('admin.products.index')],
            ['get', route('admin.products.create')],
            ['post', route('admin.products.store')],
            ['get', route('admin.products.edit', $product)],
            ['put', route('admin.products.update', $product)],
            ['delete', route('admin.products.destroy', $product)],
            ['get', route('admin.categories.index')],
            ['get', route('admin.categories.create')],
            ['post', route('admin.categories.store')],
            ['get', route('admin.categories.edit', $category)],
            ['put', route('admin.categories.update', $category)],
            ['delete', route('admin.categories.destroy', $category)],
            ['get', route('admin.orders.index')],
            ['get', route('admin.orders.show', $order)],
            ['patch', route('admin.orders.update', $order)],
        ];
    }

    public function test_a_guest_is_redirected_from_every_admin_route(): void
    {
        foreach ($this->adminRoutes() as [$method, $url]) {
            $this->$method($url)->assertRedirect(route('login'));
        }
    }

    public function test_a_customer_is_forbidden_from_every_admin_route(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_CUSTOMER]));

        foreach ($this->adminRoutes() as [$method, $url]) {
            $this->$method($url)->assertForbidden();
        }
    }

    public function test_an_admin_reaches_the_dashboard(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.dashboard'))->assertOk();
    }
}
