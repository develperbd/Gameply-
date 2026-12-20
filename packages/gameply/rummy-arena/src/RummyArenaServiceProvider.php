<?php

declare(strict_types=1);

namespace Gameply\RummyArena;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class RummyArenaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/rummy-arena.php', 'rummy-arena');
    }

    public function boot(): void
    {
        RateLimiter::for('rummy-arena-round', static fn (Request $request): Limit => Limit::perHour((int) config('rummy-arena.max_rounds_per_hour', 10))
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('rummy-arena-move', static fn (Request $request): Limit => Limit::perMinute(90)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        $this->publishes([
            __DIR__.'/../config/rummy-arena.php' => config_path('rummy-arena.php'),
        ], 'rummy-arena-config');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'rummy-arena');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
