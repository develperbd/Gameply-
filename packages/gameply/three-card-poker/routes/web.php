<?php

use Gameply\ThreeCardPoker\Http\Controllers\ThreeCardPokerController;
use Gameply\ThreeCardPoker\Http\Middleware\EnsureThreeCardPokerEnabled;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', EnsureThreeCardPokerEnabled::class])
    ->prefix('three-card-poker')
    ->name('three-card-poker.')
    ->group(function (): void {
        Route::get('/', [ThreeCardPokerController::class, 'index'])->name('index');
        Route::get('/rounds/current', [ThreeCardPokerController::class, 'current'])->name('rounds.current');
        Route::post('/rounds', [ThreeCardPokerController::class, 'store'])
            ->middleware('throttle:three-card-poker-round')
            ->name('rounds.store');
        Route::get('/rounds/{round}', [ThreeCardPokerController::class, 'show'])->name('rounds.show');
        Route::post('/rounds/{round}/decision', [ThreeCardPokerController::class, 'decide'])
            ->middleware('throttle:three-card-poker-decision')
            ->name('rounds.decision');
    });
