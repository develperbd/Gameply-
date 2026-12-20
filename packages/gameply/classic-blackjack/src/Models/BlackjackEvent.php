<?php

declare(strict_types=1);

namespace Gameply\ClassicBlackjack\Models;

use Illuminate\Database\Eloquent\Model;

final class BlackjackEvent extends Model
{
    public $timestamps = false;

    protected $table = 'blackjack_events';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }
}
