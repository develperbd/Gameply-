<?php

namespace Gameply\TournamentManagement;

use Illuminate\Support\ServiceProvider;

class TournamentManagementServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/tournament-management.php', 'tournament-management');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/tournament-management.php' => config_path('tournament-management.php'),
        ], 'tournament-management-config');

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
