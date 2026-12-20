<?php

declare(strict_types=1);

namespace Gameply\BaccaratRoyale\Models;

use Illuminate\Database\Eloquent\Model;

final class BaccaratRound extends Model
{
    protected $table = 'baccarat_rounds';

    protected $guarded = ['id'];

    protected $hidden = ['shoe'];

    protected function casts(): array
    {
        return [
            'player_cards' => 'array',
            'banker_cards' => 'array',
            'shoe' => 'encrypted:array',
            'settled_at' => 'immutable_datetime',
        ];
    }
}
