<?php

use Gameply\VideoPoker\Http\Controllers\VideoPokerController;
use Gameply\VideoPoker\Http\Middleware\EnsureVideoPokerEnabled;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', EnsureVideoPokerEnabled::class])
    ->prefix('video-poker')
    ->name('video-poker.')
    ->group(function (): void {
        Route::get('/', [VideoPokerController::class, 'index'])->name('index');
        Route::get('/rounds/current', [VideoPokerController::class, 'current'])->name('rounds.current');
        Route::post('/rounds', [VideoPokerController::class, 'store'])
            ->middleware('throttle:video-poker-round')
            ->name('rounds.store');
        Route::get('/rounds/{round}', [VideoPokerController::class, 'show'])->name('rounds.show');
        Route::post('/rounds/{round}/draw', [VideoPokerController::class, 'draw'])
            ->middleware('throttle:video-poker-round')
            ->name('rounds.draw');
    });
