<?php

return [
    'enabled' => env('VIDEO_POKER_ENABLED', true),
    'scores' => [
        'royal_flush' => 800,
        'straight_flush' => 500,
        'four_of_a_kind' => 250,
        'full_house' => 100,
        'flush' => 80,
        'straight' => 50,
        'three_of_a_kind' => 25,
        'two_pair' => 10,
        'jacks_or_better' => 5,
        'high_card' => 0,
    ],
    'max_rounds_per_hour' => 30,
];
