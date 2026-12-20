<?php

declare(strict_types=1);

namespace Gameply\ClassicBlackjack;

use Illuminate\Support\ServiceProvider;

final class ClassicBlackjackServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/classic-blackjack.php', 'classic-blackjack');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/classic-blackjack.php' => config_path('classic-blackjack.php'),
        ], 'classic-blackjack-config');

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'classic-blackjack');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
