<?php

declare(strict_types=1);

namespace Gameply\RummyArena\Models;

use Illuminate\Database\Eloquent\Model;

final class RummyArenaMove extends Model
{
    public $timestamps = false;

    protected $table = 'rummy_arena_moves';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'card_id' => 'encrypted',
            'metadata' => 'array',
        ];
    }
}
