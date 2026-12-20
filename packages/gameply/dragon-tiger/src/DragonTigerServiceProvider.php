<?php

declare(strict_types=1);

namespace Gameply\DragonTiger;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class DragonTigerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/dragon-tiger.php', 'dragon-tiger');
    }

    public function boot(): void
    {
        RateLimiter::for('dragon-tiger-round', static fn (Request $request): Limit => Limit::perHour((int) config('dragon-tiger.max_rounds_per_hour', 30))
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('dragon-tiger-prediction', static fn (Request $request): Limit => Limit::perMinute(60)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        $this->publishes([
            __DIR__.'/../config/dragon-tiger.php' => config_path('dragon-tiger.php'),
        ], 'dragon-tiger-config');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'dragon-tiger');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
