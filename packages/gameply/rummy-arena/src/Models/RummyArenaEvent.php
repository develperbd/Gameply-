<?php

declare(strict_types=1);

namespace Gameply\RummyArena\Models;

use Illuminate\Database\Eloquent\Model;

final class RummyArenaEvent extends Model
{
    public $timestamps = false;

    protected $table = 'rummy_arena_events';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }
}
