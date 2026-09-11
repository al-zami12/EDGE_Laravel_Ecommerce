<?php

namespace App\Services;

use App\Models\Product;

/**
 * A resolved cart line. Built from a session quantity plus a freshly read
 * product, so the price is always the current one.
 */
final class CartLine
{
    public readonly int $lineTotalCents;

    public function __construct(
        public readonly Product $product,
        public readonly int $quantity,
    ) {
        $this->lineTotalCents = $product->price_cents * $quantity;
    }
}
