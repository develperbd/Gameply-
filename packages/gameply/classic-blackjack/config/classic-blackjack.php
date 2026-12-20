<?php

return [
    'enabled' => env('CLASSIC_BLACKJACK_ENABLED', true),
    'base_score' => 100,
    'natural_score' => 150,
    'max_hands_per_hour' => 30,
    'max_actions_per_minute' => 30,
];
