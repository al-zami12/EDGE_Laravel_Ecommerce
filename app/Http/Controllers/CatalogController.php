<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    private const PER_PAGE = 12;

    public function index(Request $request): View
    {
        $products = Product::query()
            ->active()
            ->with('category')
            ->when(
                $request->string('category')->toString(),
                fn (Builder $query, string $slug) => $query->whereRelation('category', 'slug', $slug),
            )
            ->orderBy('name')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('catalog.index', [
            'products' => $products,
            'categories' => Category::query()->orderBy('name')->get(),
            'activeCategory' => $request->string('category')->toString(),
        ]);
    }

    /**
     * Route-model binding resolves any product by slug, inactive ones included,
     * so the storefront guard has to be explicit.
     */
    public function show(Product $product): View
    {
        abort_unless($product->is_active, 404);

        return view('catalog.show', [
            'product' => $product->load('category'),
        ]);
    }
}
