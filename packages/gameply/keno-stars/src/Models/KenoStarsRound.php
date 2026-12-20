<?php

declare(strict_types=1);

namespace Gameply\KenoStars\Models;

use Illuminate\Database\Eloquent\Model;

final class KenoStarsRound extends Model
{
    protected $table = 'keno_stars_rounds';

    protected $guarded = ['id'];

    protected $hidden = ['draw', 'nonce'];

    protected function casts(): array
    {
        return [
            'draw' => 'encrypted:array',
            'nonce' => 'encrypted',
            'player_picks' => 'array',
            'match_numbers' => 'array',
            'resolved_at' => 'immutable_datetime',
        ];
    }
}
