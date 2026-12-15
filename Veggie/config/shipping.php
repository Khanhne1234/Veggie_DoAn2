<?php

return [
    // Set city-specific fees once the store's delivery policy is known.
    'default_fee' => env('SHIPPING_DEFAULT_FEE', 15000),
    'city_fees' => [],
];
