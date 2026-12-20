<?php

declare(strict_types=1);

namespace Gameply\CaribbeanPoker\Models;

use Illuminate\Database\Eloquent\Model;

final class CaribbeanPokerAction extends Model
{
    public $timestamps = false;

    protected $table = 'caribbean_poker_actions';

    protected $guarded = ['id'];
}
