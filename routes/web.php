<?php

use App\Http\Controllers\Admin\ModuleController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name' => config('app.name', 'Gameply'),
        'status' => 'foundation',
        'message' => 'Gameply platform foundation is being built.',
    ]);
});

Route::middleware(['web', 'auth'])
    ->prefix('admin/modules')
    ->name('admin.modules.')
    ->group(function (): void {
        Route::get('/', [ModuleController::class, 'index'])->name('index');
        Route::post('/', [ModuleController::class, 'store'])->name('store');
        Route::post('/{moduleId}/validate', [ModuleController::class, 'validateModule'])->name('validate');
        Route::post('/{moduleId}/install', [ModuleController::class, 'install'])->name('install');
        Route::post('/{moduleId}/enable', [ModuleController::class, 'enable'])->name('enable');
        Route::post('/{moduleId}/disable', [ModuleController::class, 'disable'])->name('disable');
    });
