<?php

use Gameply\SolitaireClassic\Http\Controllers\SolitaireController;
use Gameply\SolitaireClassic\Http\Middleware\EnsureSolitaireClassicEnabled;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', EnsureSolitaireClassicEnabled::class])
    ->prefix('solitaire-classic')
    ->name('solitaire-classic.')
    ->group(function (): void {
        Route::get('/', [SolitaireController::class, 'index'])->name('index');
        Route::get('/games/current', [SolitaireController::class, 'current'])->name('games.current');
        Route::get('/statistics', [SolitaireController::class, 'statistics'])->name('statistics');
        Route::post('/games', [SolitaireController::class, 'store'])->middleware('throttle:solitaire-classic-games')->name('games.store');
        Route::get('/games/{game}', [SolitaireController::class, 'show'])->name('games.show');
        Route::post('/games/{game}/actions', [SolitaireController::class, 'action'])->middleware('throttle:solitaire-classic-actions')->name('games.actions');
        Route::get('/games/{game}/replay', [SolitaireController::class, 'replay'])->name('games.replay');
        Route::get('/games/{game}/hint', [SolitaireController::class, 'hint'])->middleware('throttle:solitaire-classic-actions')->name('games.hint');
        Route::post('/games/{game}/restart', [SolitaireController::class, 'restart'])->middleware('throttle:solitaire-classic-games')->name('games.restart');
        Route::post('/games/{game}/undo', [SolitaireController::class, 'undo'])->middleware('throttle:solitaire-classic-actions')->name('games.undo');
        Route::post('/games/{game}/abandon', [SolitaireController::class, 'abandon'])->middleware('throttle:solitaire-classic-actions')->name('games.abandon');
    });
