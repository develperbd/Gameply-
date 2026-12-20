<?php

return [
    'enabled' => env('THREE_CARD_POKER_ENABLED', true),
    'max_rounds_per_hour' => 30,
    'scores' => [
        'continue_dealer_not_qualified' => 20,
        'continue_player_win' => 40,
        'continue_tie' => 10,
        'continue_player_loss' => 0,
        'fold_good' => 15,
        'fold_bad' => 0,
    ],
];
