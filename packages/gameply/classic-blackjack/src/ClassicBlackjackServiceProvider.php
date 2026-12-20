<?php

declare(strict_types=1);

namespace Gameply\ClassicBlackjack;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class ClassicBlackjackServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/classic-blackjack.php', 'classic-blackjack');
    }

    public function boot(): void
    {
        RateLimiter::for('classic-blackjack-hand', static fn (Request $request): Limit => Limit::perHour((int) config('classic-blackjack.max_hands_per_hour', 30))
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('classic-blackjack-action', static fn (Request $request): Limit => Limit::perMinute((int) config('classic-blackjack.max_actions_per_minute', 30))
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        $this->publishes([
            __DIR__.'/../config/classic-blackjack.php' => config_path('classic-blackjack.php'),
        ], 'classic-blackjack-config');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'classic-blackjack');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
