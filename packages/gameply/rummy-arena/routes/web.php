<?php

use Gameply\RummyArena\Http\Controllers\RummyArenaController;
use Gameply\RummyArena\Http\Middleware\EnsureRummyArenaEnabled;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', EnsureRummyArenaEnabled::class])
    ->prefix('rummy-arena')
    ->name('rummy-arena.')
    ->group(function (): void {
        Route::get('/', [RummyArenaController::class, 'index'])->name('index');
        Route::get('/rounds/current', [RummyArenaController::class, 'current'])->name('rounds.current');
        Route::post('/rounds', [RummyArenaController::class, 'store'])
            ->middleware('throttle:rummy-arena-round')
            ->name('rounds.store');
        Route::get('/rounds/{round}', [RummyArenaController::class, 'show'])->name('rounds.show');
        Route::post('/rounds/{round}/draw', [RummyArenaController::class, 'draw'])
            ->middleware('throttle:rummy-arena-move')
            ->name('rounds.draw');
        Route::post('/rounds/{round}/discard', [RummyArenaController::class, 'discard'])
            ->middleware('throttle:rummy-arena-move')
            ->name('rounds.discard');
    });
