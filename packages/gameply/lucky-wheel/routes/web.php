<?php

use Gameply\LuckyWheel\Http\Controllers\LuckyWheelController;
use Gameply\LuckyWheel\Http\Controllers\LuckyWheelManagerController;
use Gameply\LuckyWheel\Http\Middleware\EnsureLuckyWheelEnabled;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', EnsureLuckyWheelEnabled::class])
    ->prefix('lucky-wheel')
    ->name('lucky-wheel.')
    ->group(function (): void {
        Route::get('/', [LuckyWheelController::class, 'index'])->name('index');
        Route::get('/spins/current', [LuckyWheelController::class, 'current'])->name('spins.current');
        Route::post('/spins', [LuckyWheelController::class, 'store'])
            ->middleware('throttle:lucky-wheel-spin')
            ->name('spins.store');
        Route::post('/spins/{spin}/resolve', [LuckyWheelController::class, 'resolve'])
            ->middleware('throttle:lucky-wheel-resolve')
            ->name('spins.resolve');

        Route::prefix('manage')->name('manage.')->group(function (): void {
            Route::get('/', [LuckyWheelManagerController::class, 'index'])->name('index');
            Route::post('/segments', [LuckyWheelManagerController::class, 'store'])->name('segments.store');
            Route::put('/segments/{segment}', [LuckyWheelManagerController::class, 'update'])->name('segments.update');
            Route::patch('/segments/{segment}/status', [LuckyWheelManagerController::class, 'status'])->name('segments.status');
        });
    });
