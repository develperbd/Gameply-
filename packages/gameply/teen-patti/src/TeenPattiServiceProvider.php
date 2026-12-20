<?php

declare(strict_types=1);

namespace Gameply\TeenPatti;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class TeenPattiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/teen-patti.php', 'teen-patti');
    }

    public function boot(): void
    {
        RateLimiter::for('teen-patti-round', static fn (Request $request): Limit => Limit::perHour((int) config('teen-patti.max_rounds_per_hour', 30))
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('teen-patti-decision', static fn (Request $request): Limit => Limit::perMinute(60)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        $this->publishes([
            __DIR__.'/../config/teen-patti.php' => config_path('teen-patti.php'),
        ], 'teen-patti-config');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'teen-patti');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
