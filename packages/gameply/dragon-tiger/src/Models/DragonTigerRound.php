<?php

declare(strict_types=1);

namespace Gameply\DragonTiger\Models;

use Illuminate\Database\Eloquent\Model;

final class DragonTigerRound extends Model
{
    protected $table = 'dragon_tiger_rounds';

    protected $guarded = ['id'];

    protected $hidden = ['dragon_card', 'tiger_card', 'deck', 'nonce'];

    protected function casts(): array
    {
        return [
            'dragon_card' => 'encrypted:array',
            'tiger_card' => 'encrypted:array',
            'deck' => 'encrypted:array',
            'nonce' => 'encrypted',
            'matched' => 'boolean',
            'resolved_at' => 'immutable_datetime',
        ];
    }
}
