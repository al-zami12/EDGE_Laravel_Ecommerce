<?php

namespace Tests\Feature\Models;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_belongs_to_a_category(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create();

        $this->assertTrue($product->category->is($category));
        $this->assertTrue($category->products->contains($product));
    }

    public function test_deleting_a_category_deletes_its_products(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create();

        $category->delete();

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_active_scope_excludes_inactive_products(): void
    {
        $active = Product::factory()->create(['is_active' => true]);
        Product::factory()->create(['is_active' => false]);

        $results = Product::query()->active()->get();

        $this->assertTrue($results->pluck('id')->all() === [$active->id]);
    }

    public function test_in_stock_scope_excludes_products_with_no_stock(): void
    {
        $available = Product::factory()->create(['stock' => 3]);
        Product::factory()->create(['stock' => 0]);

        $results = Product::query()->inStock()->get();

        $this->assertTrue($results->pluck('id')->all() === [$available->id]);
    }

    public function test_price_accessor_renders_minor_units_as_decimal(): void
    {
        $product = Product::factory()->create(['price_cents' => 1250]);

        $this->assertSame('12.50', $product->price);
    }

    public function test_price_accessor_groups_thousands(): void
    {
        $product = Product::factory()->create(['price_cents' => 123450]);

        $this->assertSame('1,234.50', $product->price);
    }

    public function test_slug_is_the_route_key(): void
    {
        $product = Product::factory()->create(['slug' => 'steel-kettle']);

        $this->assertSame('slug', $product->getRouteKeyName());
        $this->assertSame('steel-kettle', $product->getRouteKey());
    }
}
