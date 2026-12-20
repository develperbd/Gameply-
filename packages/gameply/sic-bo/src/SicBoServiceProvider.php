<?php

declare(strict_types=1);

namespace Gameply\SicBo;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class SicBoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/sic-bo.php', 'sic-bo');
    }

    public function boot(): void
    {
        RateLimiter::for('sic-bo-round', static fn (Request $request): Limit => Limit::perHour((int) config('sic-bo.max_rounds_per_hour', 30))
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('sic-bo-prediction', static fn (Request $request): Limit => Limit::perMinute(60)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        $this->publishes([
            __DIR__.'/../config/sic-bo.php' => config_path('sic-bo.php'),
        ], 'sic-bo-config');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'sic-bo');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
