<?php

declare(strict_types=1);

namespace Gameply\ThreeCardPoker;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class ThreeCardPokerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/three-card-poker.php', 'three-card-poker');
    }

    public function boot(): void
    {
        RateLimiter::for('three-card-poker-round', static fn (Request $request): Limit => Limit::perHour((int) config('three-card-poker.max_rounds_per_hour', 30))
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('three-card-poker-decision', static fn (Request $request): Limit => Limit::perMinute(60)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        $this->publishes([
            __DIR__.'/../config/three-card-poker.php' => config_path('three-card-poker.php'),
        ], 'three-card-poker-config');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'three-card-poker');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
