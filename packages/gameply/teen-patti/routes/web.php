<?php

use Gameply\TeenPatti\Http\Controllers\TeenPattiController;
use Gameply\TeenPatti\Http\Middleware\EnsureTeenPattiEnabled;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', EnsureTeenPattiEnabled::class])
    ->prefix('teen-patti')
    ->name('teen-patti.')
    ->group(function (): void {
        Route::get('/', [TeenPattiController::class, 'index'])->name('index');
        Route::get('/rounds/current', [TeenPattiController::class, 'current'])->name('rounds.current');
        Route::post('/rounds', [TeenPattiController::class, 'store'])
            ->middleware('throttle:teen-patti-round')
            ->name('rounds.store');
        Route::get('/rounds/{round}', [TeenPattiController::class, 'show'])->name('rounds.show');
        Route::post('/rounds/{round}/decision', [TeenPattiController::class, 'decide'])
            ->middleware('throttle:teen-patti-decision')
            ->name('rounds.decision');
    });
