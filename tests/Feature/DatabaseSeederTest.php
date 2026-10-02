<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_a_catalog(): void
    {
        $this->seed();

        $this->assertGreaterThanOrEqual(4, Category::count());
        $this->assertSame(30, Product::count());
    }

    public function test_every_seeded_product_belongs_to_a_seeded_category(): void
    {
        $this->seed();

        $categoryIds = Category::query()->pluck('id');
        $productCategoryIds = Product::query()->pluck('category_id');

        $this->assertNotEmpty($productCategoryIds);
        $this->assertTrue(
            $productCategoryIds->every(fn ($id) => $categoryIds->contains($id))
        );
    }

    public function test_it_seeds_one_admin_and_one_customer(): void
    {
        $this->seed();

        $admins = User::query()->where('role', User::ROLE_ADMIN)->get();
        $customers = User::query()->where('role', User::ROLE_CUSTOMER)->get();

        $this->assertCount(1, $admins);
        $this->assertCount(1, $customers);
        $this->assertSame('admin@example.com', $admins->first()->email);
        $this->assertSame('customer@example.com', $customers->first()->email);
    }

    public function test_the_storefront_has_something_to_show(): void
    {
        $this->seed();

        $this->assertGreaterThan(0, Product::query()->active()->inStock()->count());
    }
}
