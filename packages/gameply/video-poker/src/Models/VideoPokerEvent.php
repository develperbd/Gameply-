<?php

declare(strict_types=1);

namespace Gameply\VideoPoker\Models;

use Illuminate\Database\Eloquent\Model;

final class VideoPokerEvent extends Model
{
    public $timestamps = false;

    protected $table = 'video_poker_events';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }
}
