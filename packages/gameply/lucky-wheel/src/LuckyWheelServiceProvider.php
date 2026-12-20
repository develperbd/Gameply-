<?php

declare(strict_types=1);

namespace Gameply\LuckyWheel;

use Gameply\LuckyWheel\Contracts\RandomIntegerGenerator;
use Gameply\LuckyWheel\Services\SecureRandomIntegerGenerator;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class LuckyWheelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/lucky-wheel.php', 'lucky-wheel');
        $this->app->bind(RandomIntegerGenerator::class, SecureRandomIntegerGenerator::class);
    }

    public function boot(): void
    {
        RateLimiter::for('lucky-wheel-spin', static fn (Request $request): Limit => Limit::perHour((int) config('lucky-wheel.max_spins_per_hour', 30))
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('lucky-wheel-resolve', static fn (Request $request): Limit => Limit::perMinute(30)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        $this->publishes([
            __DIR__.'/../config/lucky-wheel.php' => config_path('lucky-wheel.php'),
        ], 'lucky-wheel-config');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'lucky-wheel');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
