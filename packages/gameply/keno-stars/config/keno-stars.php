<?php

return [
    'enabled' => env('KENO_STARS_ENABLED', true),
    'max_rounds_per_hour' => 30,
    'scores' => [0 => 0, 1 => 0, 2 => 5, 3 => 15, 4 => 30, 5 => 50],
];
