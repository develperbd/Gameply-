<?php

return [
    'enabled' => env('LUCKY_WHEEL_ENABLED', true),
    'max_spins_per_hour' => 30,
    'max_total_weight' => 1000000,
    'minimum_segments' => 8,
    'maximum_segments' => 24,
];
