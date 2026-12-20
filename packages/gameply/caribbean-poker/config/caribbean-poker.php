<?php

return [
    'enabled' => env('CARIBBEAN_POKER_ENABLED', true),
    'max_rounds_per_hour' => 30,
    'scores' => [
        'continue_dealer_not_qualified' => 20,
        'continue_player_win' => 50,
        'continue_tie' => 15,
        'continue_player_loss' => 0,
        'fold_good' => 20,
        'fold_bad' => 0,
    ],
];
