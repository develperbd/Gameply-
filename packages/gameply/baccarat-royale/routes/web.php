<?php

use Gameply\BaccaratRoyale\Http\Controllers\BaccaratController;
use Gameply\BaccaratRoyale\Http\Middleware\EnsureBaccaratRoyaleEnabled;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', EnsureBaccaratRoyaleEnabled::class])
    ->prefix('baccarat-royale')
    ->name('baccarat-royale.')
    ->group(function (): void {
        Route::get('/', [BaccaratController::class, 'index'])->name('index');
        Route::get('/rounds/current', [BaccaratController::class, 'current'])->name('rounds.current');
        Route::post('/rounds', [BaccaratController::class, 'store'])
            ->middleware('throttle:baccarat-royale-round')
            ->name('rounds.store');
        Route::get('/rounds/{round}', [BaccaratController::class, 'show'])->name('rounds.show');
        Route::post('/rounds/{round}/prediction', [BaccaratController::class, 'predict'])
            ->middleware('throttle:baccarat-royale-round')
            ->name('rounds.prediction');
    });
