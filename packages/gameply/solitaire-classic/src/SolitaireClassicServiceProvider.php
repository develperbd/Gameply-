<?php

declare(strict_types=1);

namespace Gameply\SolitaireClassic;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Gameply\SolitaireClassic\Models\SolitaireGame;
use Gameply\SolitaireClassic\Policies\SolitaireGamePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class SolitaireClassicServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/solitaire-classic.php', 'solitaire-classic');
    }

    public function boot(): void
    {
        Gate::policy(SolitaireGame::class, SolitaireGamePolicy::class);

        RateLimiter::for('solitaire-classic-games', static fn (Request $request): Limit => Limit::perHour((int) config('solitaire-classic.max_games_per_hour', 20))
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('solitaire-classic-actions', static fn (Request $request): Limit => Limit::perMinute((int) config('solitaire-classic.max_actions_per_minute', 120))
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        $this->publishes([
            __DIR__.'/../config/solitaire-classic.php' => config_path('solitaire-classic.php'),
        ], 'solitaire-classic-config');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'solitaire-classic');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
