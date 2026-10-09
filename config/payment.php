<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Gateway driver
    |--------------------------------------------------------------------------
    |
    | "fake" completes payments offline and is the default, so checkout works
    | and stays testable without credentials. Set "sslcommerz" once the store
    | credentials below are in place.
    |
    */

    'driver' => env('PAYMENT_DRIVER', 'fake'),

    'currency' => env('PAYMENT_CURRENCY', 'BDT'),

    'sslcommerz' => [
        'store_id' => env('SSLCZ_STORE_ID'),
        'store_password' => env('SSLCZ_STORE_PASSWORD'),
        'sandbox' => filter_var(env('SSLCZ_SANDBOX', true), FILTER_VALIDATE_BOOL),
    ],

];
