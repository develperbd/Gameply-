<?php

return [
    'middleware' => ['web', 'auth'],
    'management_middleware' => ['web', 'auth'],
    'max_selections_per_player' => 12,
    'round_duration_seconds' => 60,
    'history_limit' => 50,
];
