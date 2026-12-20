<?php

declare(strict_types=1);

namespace Gameply\BaccaratRoyale;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class BaccaratRoyaleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/baccarat-royale.php', 'baccarat-royale');
    }

    public function boot(): void
    {
        RateLimiter::for('baccarat-royale-round', static fn (Request $request): Limit => Limit::perHour((int) config('baccarat-royale.max_rounds_per_hour', 30))
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        $this->publishes([
            __DIR__.'/../config/baccarat-royale.php' => config_path('baccarat-royale.php'),
        ], 'baccarat-royale-config');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'baccarat-royale');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
