<?php

declare(strict_types=1);

namespace Gameply\VideoPoker\Models;

use Illuminate\Database\Eloquent\Model;

final class VideoPokerRound extends Model
{
    protected $table = 'video_poker_rounds';

    protected $guarded = ['id'];

    protected $hidden = ['deck'];

    protected function casts(): array
    {
        return [
            'initial_cards' => 'array',
            'final_cards' => 'array',
            'held_positions' => 'array',
            'deck' => 'encrypted:array',
            'settled_at' => 'immutable_datetime',
        ];
    }
}
