<?php

declare(strict_types=1);

namespace Gameply\CaribbeanPoker;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class CaribbeanPokerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/caribbean-poker.php', 'caribbean-poker');
    }

    public function boot(): void
    {
        RateLimiter::for('caribbean-poker-round', static fn (Request $request): Limit => Limit::perHour((int) config('caribbean-poker.max_rounds_per_hour', 30))
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('caribbean-poker-decision', static fn (Request $request): Limit => Limit::perMinute(60)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        $this->publishes([
            __DIR__.'/../config/caribbean-poker.php' => config_path('caribbean-poker.php'),
        ], 'caribbean-poker-config');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'caribbean-poker');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
