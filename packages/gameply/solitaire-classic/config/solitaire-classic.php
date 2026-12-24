<?php

declare(strict_types=1);

return [
    'enabled' => env('SOLITAIRE_CLASSIC_ENABLED', true),
    'max_games_per_hour' => 20,
    'max_actions_per_minute' => 120,
    'max_history' => 500,
];
