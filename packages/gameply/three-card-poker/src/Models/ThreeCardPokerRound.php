<?php

declare(strict_types=1);

namespace Gameply\ThreeCardPoker\Models;

use Illuminate\Database\Eloquent\Model;

final class ThreeCardPokerRound extends Model
{
    protected $table = 'three_card_poker_rounds';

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
