<?php

use Gameply\DragonTiger\Http\Controllers\DragonTigerController;
use Gameply\DragonTiger\Http\Middleware\EnsureDragonTigerEnabled;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', EnsureDragonTigerEnabled::class])
    ->prefix('dragon-tiger')
    ->name('dragon-tiger.')
    ->group(function (): void {
        Route::get('/', [DragonTigerController::class, 'index'])->name('index');
        Route::get('/rounds/current', [DragonTigerController::class, 'current'])->name('rounds.current');
        Route::post('/rounds', [DragonTigerController::class, 'store'])
            ->middleware('throttle:dragon-tiger-round')
            ->name('rounds.store');
        Route::get('/rounds/{round}', [DragonTigerController::class, 'show'])->name('rounds.show');
        Route::post('/rounds/{round}/prediction', [DragonTigerController::class, 'predict'])
            ->middleware('throttle:dragon-tiger-prediction')
            ->name('rounds.prediction');
    });
