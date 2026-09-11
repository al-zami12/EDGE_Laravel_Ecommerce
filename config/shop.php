<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Flat shipping rate
    |--------------------------------------------------------------------------
    |
    | Charged once per order, in minor units. Rate calculation by weight or
    | destination is out of scope for the MVP.
    |
    */

    'shipping_cents' => (int) env('SHOP_SHIPPING_CENTS', 6000),

];
