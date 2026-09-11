<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_the_index_lists_categories_with_their_product_counts(): void
    {
        $category = Category::factory()->create(['name' => 'Kitchen']);
        Product::factory()->count(2)->for($category)->create();

        $response = $this->get(route('admin.categories.index'));

        $response->assertOk();
        $response->assertSee('Kitchen');
        $this->assertSame(2, $response->viewData('categories')->first()->products_count);
    }

    public function test_an_admin_can_create_a_category(): void
    {
        $response = $this->post(route('admin.categories.store'), ['name' => 'Kitchen']);

        $response->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('categories', ['name' => 'Kitchen', 'slug' => 'kitchen']);
    }

    public function test_a_name_is_required(): void
    {
        $response = $this->post(route('admin.categories.store'), []);

        $response->assertSessionHasErrors('name');
        $this->assertSame(0, Category::query()->count());
    }

    public function test_a_duplicate_slug_is_rejected(): void
    {
        Category::factory()->create(['slug' => 'kitchen']);

        $response = $this->post(route('admin.categories.store'), ['name' => 'Kitchen']);

        $response->assertSessionHasErrors('slug');
        $this->assertSame(1, Category::query()->count());
    }

    public function test_an_admin_can_update_a_category(): void
    {
        $category = Category::factory()->create(['name' => 'Kitchen', 'slug' => 'kitchen']);

        $response = $this->put(route('admin.categories.update', $category), ['name' => 'Kitchenware']);

        $response->assertRedirect(route('admin.categories.index'));
        $this->assertSame('Kitchenware', $category->fresh()->name);
    }

    public function test_a_category_keeps_its_own_slug_when_updated(): void
    {
        $category = Category::factory()->create(['name' => 'Kitchen', 'slug' => 'kitchen']);

        $response = $this->put(route('admin.categories.update', $category), ['name' => 'Kitchen']);

        $response->assertSessionHasNoErrors();
        $this->assertSame('kitchen', $category->fresh()->slug);
    }

    public function test_an_admin_can_delete_a_category(): void
    {
        $category = Category::factory()->create();

        $response = $this->delete(route('admin.categories.destroy', $category));

        $response->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    /**
     * The schema cascades, so deleting a category takes its products with it.
     * The confirmation in the UI is the only thing standing between an admin
     * and a silent bulk delete, so the behaviour is pinned here.
     */
    public function test_deleting_a_category_deletes_its_products(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->create();

        $this->delete(route('admin.categories.destroy', $category));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }
}
