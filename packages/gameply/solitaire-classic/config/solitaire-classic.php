<?php

declare(strict_types=1);

return [
    'enabled' => env('SOLITAIRE_CLASSIC_ENABLED', true),
    'allow_foundation_return' => env('SOLITAIRE_CLASSIC_ALLOW_FOUNDATION_RETURN', false),
    'max_games_per_hour' => 20,
    'max_actions_per_minute' => 120,
    'max_history' => 500,
];
