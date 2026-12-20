<?php

use Gameply\CaribbeanPoker\Http\Controllers\CaribbeanPokerController;
use Gameply\CaribbeanPoker\Http\Middleware\EnsureCaribbeanPokerEnabled;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', EnsureCaribbeanPokerEnabled::class])
    ->prefix('caribbean-poker')
    ->name('caribbean-poker.')
    ->group(function (): void {
        Route::get('/', [CaribbeanPokerController::class, 'index'])->name('index');
        Route::get('/rounds/current', [CaribbeanPokerController::class, 'current'])->name('rounds.current');
        Route::post('/rounds', [CaribbeanPokerController::class, 'store'])
            ->middleware('throttle:caribbean-poker-round')
            ->name('rounds.store');
        Route::get('/rounds/{round}', [CaribbeanPokerController::class, 'show'])->name('rounds.show');
        Route::post('/rounds/{round}/decision', [CaribbeanPokerController::class, 'decide'])
            ->middleware('throttle:caribbean-poker-decision')
            ->name('rounds.decision');
    });
