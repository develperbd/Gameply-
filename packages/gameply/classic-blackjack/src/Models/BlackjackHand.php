<?php

declare(strict_types=1);

namespace Gameply\ClassicBlackjack\Models;

use Illuminate\Database\Eloquent\Model;

final class BlackjackHand extends Model
{
    protected $table = 'blackjack_hands';

    protected $guarded = ['id'];

    protected $hidden = ['deck'];

    protected function casts(): array
    {
        return [
            'player_cards' => 'array',
            'dealer_cards' => 'array',
            'deck' => 'encrypted:array',
            'settled_at' => 'immutable_datetime',
        ];
    }
}
