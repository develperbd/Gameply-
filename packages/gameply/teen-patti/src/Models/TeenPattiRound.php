<?php

declare(strict_types=1);

namespace Gameply\TeenPatti\Models;

use Illuminate\Database\Eloquent\Model;

final class TeenPattiRound extends Model
{
    protected $table = 'teen_patti_rounds';

    protected $guarded = ['id'];

    protected $hidden = ['player_cards', 'dealer_cards', 'deck', 'nonce'];

    protected function casts(): array
    {
        return [
            'player_cards' => 'encrypted:array',
            'dealer_cards' => 'encrypted:array',
            'deck' => 'encrypted:array',
            'nonce' => 'encrypted',
            'player_strength' => 'array',
            'dealer_strength' => 'array',
            'matched' => 'boolean',
            'resolved_at' => 'immutable_datetime',
        ];
    }
}
