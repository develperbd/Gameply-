<?php

declare(strict_types=1);

namespace Gameply\VideoPoker\Models;

use Illuminate\Database\Eloquent\Model;

final class VideoPokerAction extends Model
{
    public $timestamps = false;

    protected $table = 'video_poker_actions';

    protected $guarded = ['id'];
}
