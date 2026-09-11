<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * A session-backed cart holding [product_id => quantity] and nothing else.
 *
 * Prices are deliberately absent from the session. They are resolved from the
 * database on every read, so there is no client-held price for a tampered
 * request to attack.
 */
final class CartService
{
    private const SESSION_KEY = 'cart';

    public function __construct(private readonly Session $session) {}

    public function add(Product $product, int $quantity = 1): void
    {
        $this->update($product, $this->quantityFor($product) + $quantity);
    }

    public function update(Product $product, int $quantity): void
    {
        $items = $this->items();

        if ($quantity <= 0) {
            unset($items[$product->id]);
        } else {
            $items[$product->id] = $quantity;
        }

        $this->session->put(self::SESSION_KEY, $items);
    }

    public function remove(Product $product): void
    {
        $this->update($product, 0);
    }

    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }

    public function quantityFor(Product $product): int
    {
        return (int) ($this->items()[$product->id] ?? 0);
    }

    public function isEmpty(): bool
    {
        return $this->lines()->isEmpty();
    }

    /**
     * Products that have been deleted or deactivated since they were added
     * simply fall out of the cart.
     *
     * @return Collection<int, CartLine>
     */
    public function lines(): Collection
    {
        $items = $this->items();

        if ($items === []) {
            return collect();
        }

        return Product::query()
            ->active()
            ->whereIn('id', array_keys($items))
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product) => new CartLine($product, (int) $items[$product->id]))
            ->values();
    }

    public function subtotalCents(): int
    {
        return (int) $this->lines()->sum(fn (CartLine $line) => $line->lineTotalCents);
    }

    public function itemCount(): int
    {
        return (int) $this->lines()->sum(fn (CartLine $line) => $line->quantity);
    }

    /**
     * @return array<int, int>
     */
    private function items(): array
    {
        return $this->session->get(self::SESSION_KEY, []);
    }
}
