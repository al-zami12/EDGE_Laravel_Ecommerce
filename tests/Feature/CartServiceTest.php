<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartServiceTest extends TestCase
{
    use RefreshDatabase;

    private function cart(): CartService
    {
        return $this->app->make(CartService::class);
    }

    public function test_adding_a_product_stores_its_quantity(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $this->cart()->add($product, 2);

        $this->assertSame(2, $this->cart()->quantityFor($product));
    }

    public function test_adding_the_same_product_again_increases_the_quantity(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $this->cart()->add($product, 2);
        $this->cart()->add($product, 3);

        $this->assertSame(5, $this->cart()->quantityFor($product));
    }

    public function test_update_sets_an_exact_quantity(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $this->cart()->add($product, 5);

        $this->cart()->update($product, 2);

        $this->assertSame(2, $this->cart()->quantityFor($product));
    }

    public function test_updating_to_zero_removes_the_line(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $this->cart()->add($product, 5);

        $this->cart()->update($product, 0);

        $this->assertSame(0, $this->cart()->quantityFor($product));
        $this->assertTrue($this->cart()->isEmpty());
    }

    public function test_remove_drops_the_line(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $this->cart()->add($product, 5);

        $this->cart()->remove($product);

        $this->assertTrue($this->cart()->isEmpty());
    }

    public function test_clear_empties_the_cart(): void
    {
        $this->cart()->add(Product::factory()->create(['stock' => 10]), 1);
        $this->cart()->add(Product::factory()->create(['stock' => 10]), 1);

        $this->cart()->clear();

        $this->assertTrue($this->cart()->isEmpty());
        $this->assertCount(0, $this->cart()->lines());
    }

    public function test_a_line_total_is_the_unit_price_times_the_quantity(): void
    {
        $product = Product::factory()->create(['price_cents' => 1250, 'stock' => 10]);
        $this->cart()->add($product, 3);

        $line = $this->cart()->lines()->first();

        $this->assertSame(3750, $line->lineTotalCents);
    }

    /**
     * The cart holds quantities only. A price change between adding and
     * viewing must be reflected, because the price is never stored.
     */
    public function test_line_prices_are_resolved_from_the_database_on_every_read(): void
    {
        $product = Product::factory()->create(['price_cents' => 1000, 'stock' => 10]);
        $this->cart()->add($product, 2);

        $product->update(['price_cents' => 1500]);

        $this->assertSame(3000, $this->cart()->subtotalCents());
    }

    public function test_the_subtotal_sums_every_line(): void
    {
        $first = Product::factory()->create(['price_cents' => 1000, 'stock' => 10]);
        $second = Product::factory()->create(['price_cents' => 250, 'stock' => 10]);

        $this->cart()->add($first, 2);
        $this->cart()->add($second, 4);

        $this->assertSame(3000, $this->cart()->subtotalCents());
    }

    public function test_a_product_deleted_from_the_catalogue_drops_out_of_the_cart(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $this->cart()->add($product, 2);

        $product->delete();

        $this->assertCount(0, $this->cart()->lines());
        $this->assertSame(0, $this->cart()->subtotalCents());
    }

    public function test_an_inactive_product_drops_out_of_the_cart(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $this->cart()->add($product, 2);

        $product->update(['is_active' => false]);

        $this->assertCount(0, $this->cart()->lines());
    }
}
