<?php

declare(strict_types=1);

namespace Gameply\ClassicBlackjack\Models;

use Illuminate\Database\Eloquent\Model;

final class BlackjackAction extends Model
{
    public $timestamps = false;

    protected $table = 'blackjack_actions';

    protected $guarded = ['id'];
}
