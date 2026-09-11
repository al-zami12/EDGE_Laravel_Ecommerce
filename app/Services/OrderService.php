<?php

namespace App\Services;

use App\Exceptions\CartIsEmptyException;
use App\Exceptions\InsufficientStockException;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\DatabaseManager;

/**
 * Turns a cart into an order.
 *
 * Everything that decides what the customer is charged is re-read inside the
 * transaction under a row lock. The cart contributes quantities and nothing
 * else.
 */
final class OrderService
{
    public function __construct(
        private readonly CartService $cart,
        private readonly DatabaseManager $db,
    ) {}

    /**
     * @param  array<string, string>  $shipping
     *
     * @throws CartIsEmptyException
     * @throws InsufficientStockException
     */
    public function place(User $user, array $shipping): Order
    {
        $quantities = $this->cart->lines()
            ->mapWithKeys(fn (CartLine $line) => [$line->product->id => $line->quantity])
            ->all();

        if ($quantities === []) {
            throw new CartIsEmptyException;
        }

        $order = $this->db->transaction(function () use ($user, $shipping, $quantities): Order {
            $products = Product::query()
                ->whereIn('id', array_keys($quantities))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotalCents = 0;
            $items = [];

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);

                if ($product === null || ! $product->is_active) {
                    throw InsufficientStockException::unavailable('A product in your cart');
                }

                if ($product->stock < $quantity) {
                    throw InsufficientStockException::for($product, $quantity);
                }

                $lineTotalCents = $product->price_cents * $quantity;
                $subtotalCents += $lineTotalCents;

                $items[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price_cents' => $product->price_cents,
                    'quantity' => $quantity,
                    'line_total_cents' => $lineTotalCents,
                ];
            }

            $shippingCents = (int) config('shop.shipping_cents');

            $order = Order::create([
                'user_id' => $user->id,
                'status' => Order::STATUS_PENDING,
                'subtotal_cents' => $subtotalCents,
                'shipping_cents' => $shippingCents,
                'total_cents' => $subtotalCents + $shippingCents,
                'shipping_name' => $shipping['shipping_name'],
                'shipping_phone' => $shipping['shipping_phone'],
                'shipping_address' => $shipping['shipping_address'],
                'shipping_city' => $shipping['shipping_city'],
            ]);

            $order->items()->createMany($items);

            foreach ($quantities as $productId => $quantity) {
                $products->get($productId)->decrement('stock', $quantity);
            }

            return $order;
        });

        // Outside the transaction: the session is not rolled back with the
        // database, so the cart must only be cleared once the order is durable.
        $this->cart->clear();

        return $order->load('items');
    }
}
