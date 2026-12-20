<?php

use Gameply\RoyalRoulette\Http\Controllers\RouletteRoundController;
use Illuminate\Support\Facades\Route;

Route::prefix('royal-roulette')->name('royal-roulette.')->group(function (): void {
    Route::middleware(config('royal-roulette.management_middleware', ['web', 'auth']))->group(function (): void {
        Route::post('/rounds', [RouletteRoundController::class, 'store'])->name('rounds.store');
        Route::post('/rounds/{round}/resolve', [RouletteRoundController::class, 'resolve'])->name('rounds.resolve');
    });
    Route::middleware(config('royal-roulette.middleware', ['web', 'auth']))->group(function (): void {
        Route::get('/rounds/{round}', [RouletteRoundController::class, 'show'])->name('rounds.show');
        Route::post('/rounds/{round}/predictions', [RouletteRoundController::class, 'predict'])->name('rounds.predictions.store');
    });
});
