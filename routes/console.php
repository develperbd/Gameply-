<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('gameply:about', function () {
    $this->info('Gameply modular platform foundation.');
})->purpose('Display Gameply platform information');
