<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name' => config('app.name', 'Gameply'),
        'status' => 'foundation',
        'message' => 'Gameply platform foundation is being built.',
    ]);
});
