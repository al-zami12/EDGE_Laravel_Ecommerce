<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_can_add_a_product_to_the_cart(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $response = $this->post(route('cart.store', $product), ['quantity' => 2]);

        $response->assertRedirect(route('cart.index'));
        $this->assertSame(2, $this->get(route('cart.index'))->viewData('lines')->first()->quantity);
    }

    public function test_adding_defaults_to_a_quantity_of_one(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $this->post(route('cart.store', $product));

        $this->assertSame(1, $this->get(route('cart.index'))->viewData('lines')->first()->quantity);
    }

    public function test_the_cart_page_shows_lines_and_the_subtotal(): void
    {
        $product = Product::factory()->create(['name' => 'Steel Kettle', 'price_cents' => 1250, 'stock' => 10]);
        $this->post(route('cart.store', $product), ['quantity' => 2]);

        $response = $this->get(route('cart.index'));

        $response->assertOk();
        $response->assertSee('Steel Kettle');
        $this->assertSame(2500, $response->viewData('subtotalCents'));
    }

    public function test_an_empty_cart_renders(): void
    {
        $response = $this->get(route('cart.index'));

        $response->assertOk();
        $this->assertSame(0, $response->viewData('subtotalCents'));
    }

    public function test_a_quantity_can_be_updated(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $this->post(route('cart.store', $product), ['quantity' => 2]);

        $this->patch(route('cart.update', $product), ['quantity' => 5]);

        $this->assertSame(5, $this->get(route('cart.index'))->viewData('lines')->first()->quantity);
    }

    public function test_a_line_can_be_removed(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $this->post(route('cart.store', $product), ['quantity' => 2]);

        $this->delete(route('cart.destroy', $product));

        $this->assertCount(0, $this->get(route('cart.index'))->viewData('lines'));
    }

    public function test_a_quantity_below_one_is_rejected(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $response = $this->post(route('cart.store', $product), ['quantity' => 0]);

        $response->assertSessionHasErrors('quantity');
    }

    public function test_a_non_numeric_quantity_is_rejected(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $response = $this->post(route('cart.store', $product), ['quantity' => 'many']);

        $response->assertSessionHasErrors('quantity');
    }

    public function test_an_inactive_product_cannot_be_added(): void
    {
        $product = Product::factory()->inactive()->create();

        $response = $this->post(route('cart.store', $product), ['quantity' => 1]);

        $response->assertNotFound();
    }

    /**
     * The cart holds no price, so a price submitted with the request has
     * nothing to overwrite. The subtotal must come from the database.
     */
    public function test_a_submitted_price_is_ignored(): void
    {
        $product = Product::factory()->create(['price_cents' => 5000, 'stock' => 10]);

        $this->post(route('cart.store', $product), [
            'quantity' => 2,
            'price_cents' => 1,
            'price' => '0.01',
            'unit_price_cents' => 1,
            'line_total_cents' => 2,
            'subtotal_cents' => 2,
        ]);

        $response = $this->get(route('cart.index'));

        $this->assertSame(10000, $response->viewData('subtotalCents'));
    }
}
