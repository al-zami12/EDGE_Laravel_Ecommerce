<?php

namespace App\Http\Controllers;

use App\Exceptions\CartIsEmptyException;
use App\Exceptions\InsufficientStockException;
use App\Http\Requests\StoreOrderRequest;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CheckoutController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function show(): View|RedirectResponse
    {
        if ($this->cart->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        $subtotalCents = $this->cart->subtotalCents();
        $shippingCents = (int) config('shop.shipping_cents');

        return view('checkout.show', [
            'lines' => $this->cart->lines(),
            'subtotalCents' => $subtotalCents,
            'shippingCents' => $shippingCents,
            'totalCents' => $subtotalCents + $shippingCents,
        ]);
    }

    public function store(StoreOrderRequest $request, OrderService $orders): RedirectResponse
    {
        try {
            // validated() carries shipping details and nothing else, so a
            // submitted total or status cannot reach the order.
            $order = $orders->place($request->user(), $request->validated());
        } catch (CartIsEmptyException|InsufficientStockException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order)->with('status', 'Order placed.');
    }
}
