<?php

declare(strict_types=1);

namespace Gameply\RoyalRoulette;

use Gameply\RoyalRoulette\Console\Commands\ResolveExpiredRouletteRounds;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;

final class RoyalRouletteServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/royal-roulette.php', 'royal-roulette');
    }

    public function boot(): void
    {
        $this->publishes([__DIR__.'/../config/royal-roulette.php' => config_path('royal-roulette.php')], 'royal-roulette-config');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'royal-roulette');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        if ($this->app->runningInConsole()) {
            $this->commands([ResolveExpiredRouletteRounds::class]);
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('royal-roulette:resolve-expired')->everyMinute()->withoutOverlapping();
        });
    }
}
