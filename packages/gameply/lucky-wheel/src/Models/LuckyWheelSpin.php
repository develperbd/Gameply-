<?php

declare(strict_types=1);

namespace Gameply\LuckyWheel\Models;

use Illuminate\Database\Eloquent\Model;

final class LuckyWheelSpin extends Model
{
    protected $table = 'lucky_wheel_spins';

    protected $guarded = ['id'];

    protected $hidden = ['segment_snapshot', 'winning_segment', 'nonce'];

    protected function casts(): array
    {
        return [
            'segment_snapshot' => 'encrypted:array',
            'winning_segment' => 'encrypted:array',
            'nonce' => 'encrypted',
            'resolved_at' => 'immutable_datetime',
        ];
    }
}
