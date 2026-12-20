<?php

declare(strict_types=1);

namespace Gameply\CaribbeanPoker\Models;

use Illuminate\Database\Eloquent\Model;

final class CaribbeanPokerRound extends Model
{
    protected $table = 'caribbean_poker_rounds';

    protected $guarded = ['id'];

    protected $hidden = ['dealer_cards', 'deck'];

    protected function casts(): array
    {
        return [
            'player_cards' => 'array',
            'dealer_up_card' => 'array',
            'dealer_cards' => 'encrypted:array',
            'deck' => 'encrypted:array',
            'dealer_qualifies' => 'boolean',
            'resolved_at' => 'immutable_datetime',
        ];
    }
}
