<?php

use Gameply\KenoStars\Http\Controllers\KenoStarsController;
use Gameply\KenoStars\Http\Middleware\EnsureKenoStarsEnabled;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', EnsureKenoStarsEnabled::class])
    ->prefix('keno-stars')
    ->name('keno-stars.')
    ->group(function (): void {
        Route::get('/', [KenoStarsController::class, 'index'])->name('index');
        Route::get('/probabilities', [KenoStarsController::class, 'probabilities'])->name('probabilities');
        Route::get('/rounds/current', [KenoStarsController::class, 'current'])->name('rounds.current');
        Route::post('/rounds', [KenoStarsController::class, 'store'])
            ->middleware('throttle:keno-stars-round')
            ->name('rounds.store');
        Route::get('/rounds/{round}', [KenoStarsController::class, 'show'])->name('rounds.show');
        Route::post('/rounds/{round}/selection', [KenoStarsController::class, 'select'])
            ->middleware('throttle:keno-stars-selection')
            ->name('rounds.selection');
    });
