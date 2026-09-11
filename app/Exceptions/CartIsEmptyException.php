<?php

namespace App\Exceptions;

use RuntimeException;

class CartIsEmptyException extends RuntimeException
{
    public function __construct(string $message = 'Your cart is empty.')
    {
        parent::__construct($message);
    }
}
