<?php

declare(strict_types=1);

namespace Gameply\ThreeCardPoker\Models;

use Illuminate\Database\Eloquent\Model;

final class ThreeCardPokerEvent extends Model
{
    public $timestamps = false;

    protected $table = 'three_card_poker_events';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }
}
