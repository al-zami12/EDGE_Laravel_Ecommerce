<?php

namespace Tests\Feature\Models;

use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_slug_is_the_route_key(): void
    {
        $category = Category::factory()->create(['slug' => 'home-appliances']);

        $this->assertSame('slug', $category->getRouteKeyName());
        $this->assertSame('home-appliances', $category->getRouteKey());
    }

    public function test_slug_must_be_unique(): void
    {
        Category::factory()->create(['slug' => 'kitchen']);

        $this->expectException(QueryException::class);

        Category::factory()->create(['slug' => 'kitchen']);
    }
}
