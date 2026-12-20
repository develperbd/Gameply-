<?php

declare(strict_types=1);

namespace Gameply\KenoStars;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class KenoStarsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/keno-stars.php', 'keno-stars');
    }

    public function boot(): void
    {
        RateLimiter::for('keno-stars-round', static fn (Request $request): Limit => Limit::perHour((int) config('keno-stars.max_rounds_per_hour', 30))
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('keno-stars-selection', static fn (Request $request): Limit => Limit::perMinute(60)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        $this->publishes([
            __DIR__.'/../config/keno-stars.php' => config_path('keno-stars.php'),
        ], 'keno-stars-config');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'keno-stars');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
