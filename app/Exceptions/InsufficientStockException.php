<?php

namespace App\Exceptions;

use App\Models\Product;
use RuntimeException;

/**
 * Raised when a cart line cannot be fulfilled from stock at placement time.
 */
class InsufficientStockException extends RuntimeException
{
    public static function for(Product $product, int $requested): self
    {
        return new self(sprintf(
            'Only %d of "%s" left in stock; you asked for %d.',
            $product->stock,
            $product->name,
            $requested,
        ));
    }

    public static function unavailable(string $productName): self
    {
        return new self(sprintf('"%s" is no longer available.', $productName));
    }
}
