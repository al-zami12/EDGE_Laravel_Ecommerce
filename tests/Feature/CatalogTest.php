<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_listing_shows_active_products(): void
    {
        $product = Product::factory()->create(['name' => 'Steel Kettle']);

        $response = $this->get(route('catalog.index'));

        $response->assertOk();
        $response->assertSee('Steel Kettle');
    }

    public function test_the_listing_hides_inactive_products(): void
    {
        Product::factory()->inactive()->create(['name' => 'Discontinued Lamp']);

        $response = $this->get(route('catalog.index'));

        $response->assertOk();
        $response->assertDontSee('Discontinued Lamp');
    }

    public function test_the_listing_paginates_at_twelve_per_page(): void
    {
        Product::factory()->count(13)->create();

        $response = $this->get(route('catalog.index'));

        $response->assertOk();
        $this->assertCount(12, $response->viewData('products'));
    }

    public function test_the_second_page_holds_the_remaining_products(): void
    {
        Product::factory()->count(13)->create();

        $response = $this->get(route('catalog.index', ['page' => 2]));

        $response->assertOk();
        $this->assertCount(1, $response->viewData('products'));
    }

    public function test_the_category_filter_narrows_the_listing(): void
    {
        $kitchen = Category::factory()->create(['slug' => 'kitchen']);
        Product::factory()->for($kitchen)->create(['name' => 'Steel Kettle']);
        Product::factory()->create(['name' => 'Desk Lamp']);

        $response = $this->get(route('catalog.index', ['category' => 'kitchen']));

        $response->assertOk();
        $response->assertSee('Steel Kettle');
        $response->assertDontSee('Desk Lamp');
    }

    public function test_an_unknown_category_filter_returns_no_products(): void
    {
        Product::factory()->create(['name' => 'Steel Kettle']);

        $response = $this->get(route('catalog.index', ['category' => 'no-such-category']));

        $response->assertOk();
        $response->assertDontSee('Steel Kettle');
    }

    public function test_the_product_page_shows_the_product(): void
    {
        $product = Product::factory()->create([
            'name' => 'Steel Kettle',
            'slug' => 'steel-kettle',
            'price_cents' => 1250,
        ]);

        $response = $this->get(route('catalog.show', $product));

        $response->assertOk();
        $response->assertSee('Steel Kettle');
        $response->assertSee('12.50');
    }

    public function test_the_product_page_404s_for_an_inactive_product(): void
    {
        $product = Product::factory()->inactive()->create(['slug' => 'discontinued-lamp']);

        $response = $this->get(route('catalog.show', $product));

        $response->assertNotFound();
    }

    public function test_the_product_page_offers_an_add_to_cart_control(): void
    {
        $product = Product::factory()->create(['stock' => 5]);

        $response = $this->get(route('catalog.show', $product));

        $response->assertSee(route('cart.store', $product));
        $response->assertSee('Add to cart');
    }

    public function test_an_out_of_stock_product_offers_no_add_to_cart_control(): void
    {
        $product = Product::factory()->outOfStock()->create();

        $response = $this->get(route('catalog.show', $product));

        $response->assertOk();
        $response->assertDontSee('Add to cart');
    }
}
