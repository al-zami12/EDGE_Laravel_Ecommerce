<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => Category::factory()->create()->id,
            'name' => 'Steel Kettle',
            'description' => 'A kettle made of steel.',
            'price' => '12.50',
            'stock' => 5,
            'is_active' => 1,
        ], $overrides);
    }

    public function test_the_index_lists_products_including_inactive_ones(): void
    {
        Product::factory()->create(['name' => 'Steel Kettle']);
        Product::factory()->inactive()->create(['name' => 'Discontinued Lamp']);

        $response = $this->get(route('admin.products.index'));

        $response->assertOk();
        $response->assertSee('Steel Kettle');
        $response->assertSee('Discontinued Lamp');
    }

    public function test_an_admin_can_create_a_product(): void
    {
        $response = $this->post(route('admin.products.store'), $this->validPayload());

        $response->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseHas('products', [
            'name' => 'Steel Kettle',
            'slug' => 'steel-kettle',
            'stock' => 5,
        ]);
    }

    /**
     * The form takes major units because that is what a human types; the
     * column stores minor units. 19.99 is the classic float trap: 19.99 * 100
     * is 1998.9999999999998 in binary floating point.
     */
    public function test_a_price_in_major_units_is_stored_as_minor_units(): void
    {
        $this->post(route('admin.products.store'), $this->validPayload(['price' => '19.99']));

        $this->assertSame(1999, Product::query()->sole()->price_cents);
    }

    public function test_the_slug_defaults_to_a_slugified_name(): void
    {
        $this->post(route('admin.products.store'), $this->validPayload(['name' => 'Cast Iron Pan']));

        $this->assertSame('cast-iron-pan', Product::query()->sole()->slug);
    }

    public function test_a_duplicate_slug_is_rejected(): void
    {
        Product::factory()->create(['slug' => 'steel-kettle']);

        $response = $this->post(route('admin.products.store'), $this->validPayload([
            'name' => 'Steel Kettle',
        ]));

        $response->assertSessionHasErrors('slug');
        $this->assertSame(1, Product::query()->count());
    }

    public function test_an_uploaded_image_is_stored_and_linked(): void
    {
        Storage::fake('public');

        $this->post(route('admin.products.store'), $this->validPayload([
            'image' => UploadedFile::fake()->image('kettle.jpg'),
        ]));

        $product = Product::query()->sole();
        $this->assertNotNull($product->image_path);
        Storage::disk('public')->assertExists($product->image_path);
    }

    public function test_a_non_image_upload_is_rejected(): void
    {
        Storage::fake('public');

        $response = $this->post(route('admin.products.store'), $this->validPayload([
            'image' => UploadedFile::fake()->create('invoice.pdf', 16, 'application/pdf'),
        ]));

        $response->assertSessionHasErrors('image');
        $this->assertSame(0, Product::query()->count());
    }

    public function test_creating_requires_a_name_a_price_a_stock_and_a_category(): void
    {
        $response = $this->post(route('admin.products.store'), []);

        $response->assertSessionHasErrors(['name', 'price', 'stock', 'category_id']);
        $this->assertSame(0, Product::query()->count());
    }

    public function test_a_negative_price_is_rejected(): void
    {
        $response = $this->post(route('admin.products.store'), $this->validPayload(['price' => '-1']));

        $response->assertSessionHasErrors('price');
    }

    public function test_a_negative_stock_is_rejected(): void
    {
        $response = $this->post(route('admin.products.store'), $this->validPayload(['stock' => -1]));

        $response->assertSessionHasErrors('stock');
    }

    public function test_an_unknown_category_is_rejected(): void
    {
        $response = $this->post(route('admin.products.store'), $this->validPayload(['category_id' => 9999]));

        $response->assertSessionHasErrors('category_id');
    }

    public function test_an_admin_can_edit_a_product(): void
    {
        $product = Product::factory()->create(['name' => 'Steel Kettle']);

        $this->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Steel Kettle');
    }

    public function test_an_admin_can_update_a_product(): void
    {
        $product = Product::factory()->create(['price_cents' => 1000, 'stock' => 1]);

        $response = $this->put(route('admin.products.update', $product), $this->validPayload([
            'category_id' => $product->category_id,
            'name' => 'Renamed Kettle',
            'price' => '25.00',
            'stock' => 9,
        ]));

        $response->assertRedirect(route('admin.products.index'));
        $product->refresh();
        $this->assertSame('Renamed Kettle', $product->name);
        $this->assertSame(2500, $product->price_cents);
        $this->assertSame(9, $product->stock);
    }

    public function test_a_product_keeps_its_own_slug_when_updated(): void
    {
        $product = Product::factory()->create(['name' => 'Steel Kettle', 'slug' => 'steel-kettle']);

        $response = $this->put(route('admin.products.update', $product), $this->validPayload([
            'category_id' => $product->category_id,
            'name' => 'Steel Kettle',
        ]));

        $response->assertSessionHasNoErrors();
        $this->assertSame('steel-kettle', $product->fresh()->slug);
    }

    public function test_unchecking_active_deactivates_the_product(): void
    {
        $product = Product::factory()->create(['is_active' => true]);

        $payload = $this->validPayload(['category_id' => $product->category_id]);
        unset($payload['is_active']);

        $this->put(route('admin.products.update', $product), $payload);

        $this->assertFalse($product->fresh()->is_active);
    }

    public function test_an_admin_can_delete_a_product(): void
    {
        $product = Product::factory()->create();

        $response = $this->delete(route('admin.products.destroy', $product));

        $response->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }
}
