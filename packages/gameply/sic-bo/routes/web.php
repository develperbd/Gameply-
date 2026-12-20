<?php

use Gameply\SicBo\Http\Controllers\SicBoController;
use Gameply\SicBo\Http\Middleware\EnsureSicBoEnabled;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', EnsureSicBoEnabled::class])
    ->prefix('sic-bo')
    ->name('sic-bo.')
    ->group(function (): void {
        Route::get('/', [SicBoController::class, 'index'])->name('index');
        Route::get('/probabilities', [SicBoController::class, 'probabilities'])->name('probabilities');
        Route::get('/rounds/current', [SicBoController::class, 'current'])->name('rounds.current');
        Route::post('/rounds', [SicBoController::class, 'store'])
            ->middleware('throttle:sic-bo-round')
            ->name('rounds.store');
        Route::get('/rounds/{round}', [SicBoController::class, 'show'])->name('rounds.show');
        Route::post('/rounds/{round}/prediction', [SicBoController::class, 'predict'])
            ->middleware('throttle:sic-bo-prediction')
            ->name('rounds.prediction');
    });
