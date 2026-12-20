<?php

use Gameply\ClassicBlackjack\Http\Controllers\BlackjackController;
use Gameply\ClassicBlackjack\Http\Middleware\EnsureClassicBlackjackEnabled;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', EnsureClassicBlackjackEnabled::class])
    ->prefix('classic-blackjack')
    ->name('classic-blackjack.')
    ->group(function (): void {
        Route::get('/', [BlackjackController::class, 'index'])->name('index');
        Route::get('/hands/current', [BlackjackController::class, 'current'])->name('hands.current');
        Route::post('/hands', [BlackjackController::class, 'store'])
            ->middleware('throttle:classic-blackjack-hand')
            ->name('hands.store');
        Route::get('/hands/{hand}', [BlackjackController::class, 'show'])->name('hands.show');
        Route::post('/hands/{hand}/actions', [BlackjackController::class, 'action'])
            ->middleware('throttle:classic-blackjack-action')
            ->name('hands.actions.store');
    });
