<?php

return [
    'enabled' => env('SIC_BO_ENABLED', true),
    'max_rounds_per_hour' => 30,
    'scores' => [
        'big' => 10,
        'small' => 10,
        'exact_total' => 25,
        'any_triple' => 40,
        'specific_triple' => 50,
        'specific_pair' => 20,
    ],
];
