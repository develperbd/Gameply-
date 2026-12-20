<?php

declare(strict_types=1);

namespace Gameply\RummyArena\Models;

use Illuminate\Database\Eloquent\Model;

final class RummyArenaRound extends Model
{
    protected $table = 'rummy_arena_rounds';

    protected $guarded = ['id'];

    protected $hidden = ['player_hand', 'opponent_hand', 'deck', 'stock', 'discard_pile', 'nonce', 'bot_seed'];

    protected function casts(): array
    {
        return [
            'player_hand' => 'encrypted:array',
            'opponent_hand' => 'encrypted:array',
            'deck' => 'encrypted:array',
            'stock' => 'encrypted:array',
            'discard_pile' => 'encrypted:array',
            'nonce' => 'encrypted',
            'bot_seed' => 'encrypted',
            'wild_indicator' => 'array',
            'turn_count' => 'integer',
            'state_version' => 'integer',
            'score_awarded' => 'integer',
            'resolved_at' => 'immutable_datetime',
        ];
    }
}
