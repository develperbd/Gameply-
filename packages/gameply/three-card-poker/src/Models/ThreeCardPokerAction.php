<?php

declare(strict_types=1);

namespace Gameply\ThreeCardPoker\Models;

use Illuminate\Database\Eloquent\Model;

final class ThreeCardPokerAction extends Model
{
    public $timestamps = false;

    protected $table = 'three_card_poker_actions';

    protected $guarded = ['id'];
}
