<?php

return [
    'enabled' => env('DRAGON_TIGER_ENABLED', true),
    'max_rounds_per_hour' => 30,
    'scores' => [
        'dragon' => 10,
        'tiger' => 10,
        'tie' => 25,
    ],
];
