<?php

use Gameply\TournamentManagement\Http\Controllers\TournamentController;
use Gameply\TournamentManagement\Http\Controllers\TournamentMatchResultController;
use Gameply\TournamentManagement\Http\Controllers\TournamentRegistrationController;
use Illuminate\Support\Facades\Route;

Route::prefix('tournament-management')
    ->name('tournament-management.')
    ->group(function (): void {
        Route::middleware(config('tournament-management.management_middleware', ['web', 'auth']))
            ->group(function (): void {
                Route::post('/tournaments', [TournamentController::class, 'store'])->name('tournaments.store');
                Route::post('/tournaments/{tournament}/registration/open', [TournamentController::class, 'openRegistration'])->name('tournaments.registration.open');
                Route::post('/tournaments/{tournament}/start', [TournamentController::class, 'start'])->name('tournaments.start');
                Route::post('/tournaments/{tournament}/bracket', [TournamentController::class, 'generateBracket'])->name('tournaments.bracket');
                Route::post('/tournaments/{tournament}/complete', [TournamentController::class, 'complete'])->name('tournaments.complete');
                Route::post('/tournaments/{tournament}/cancel', [TournamentController::class, 'cancel'])->name('tournaments.cancel');
                Route::post('/matches/{match}/result', [TournamentMatchResultController::class, 'store'])->name('matches.result');
            });

        Route::middleware(config('tournament-management.registration_middleware', ['web', 'auth']))
            ->post('/tournaments/{tournament}/registrations', [TournamentRegistrationController::class, 'store'])
            ->name('tournaments.registrations.store');
    });
