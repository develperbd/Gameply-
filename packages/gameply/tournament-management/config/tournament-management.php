<?php

return [
    'table_prefix' => env('TOURNAMENT_TABLE_PREFIX', 'gameply_'),
    'default_timezone' => env('TOURNAMENT_DEFAULT_TIMEZONE', 'UTC'),
    'registration_middleware' => ['web', 'auth'],
    'management_middleware' => ['web', 'auth'],
    'minimum_participants' => 2,
];
