<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function index(): View
    {
        return view('cart.index', [
            'lines' => $this->cart->lines(),
            'subtotalCents' => $this->cart->subtotalCents(),
            'shippingCents' => (int) config('shop.shipping_cents'),
        ]);
    }

    public function store(StoreCartItemRequest $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);

        $this->cart->add($product, $request->quantity());

        return redirect()
            ->route('cart.index')
            ->with('status', sprintf('%s added to your cart.', $product->name));
    }

    public function update(UpdateCartItemRequest $request, Product $product): RedirectResponse
    {
        $this->cart->update($product, $request->quantity());

        return redirect()->route('cart.index')->with('status', 'Cart updated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->cart->remove($product);

        return redirect()->route('cart.index')->with('status', 'Item removed.');
    }
}
