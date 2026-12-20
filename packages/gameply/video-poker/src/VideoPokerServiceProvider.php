<?php

declare(strict_types=1);

namespace Gameply\VideoPoker;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class VideoPokerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/video-poker.php', 'video-poker');
    }

    public function boot(): void
    {
        RateLimiter::for('video-poker-round', static fn (Request $request): Limit => Limit::perHour((int) config('video-poker.max_rounds_per_hour', 30))
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('video-poker-draw', static fn (Request $request): Limit => Limit::perMinute(60)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        $this->publishes([
            __DIR__.'/../config/video-poker.php' => config_path('video-poker.php'),
        ], 'video-poker-config');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'video-poker');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
