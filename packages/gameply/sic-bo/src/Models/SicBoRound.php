<?php

declare(strict_types=1);

namespace Gameply\SicBo\Models;

use Illuminate\Database\Eloquent\Model;

final class SicBoRound extends Model
{
    protected $table = 'sic_bo_rounds';

    protected $guarded = ['id'];

    protected $hidden = ['dice', 'nonce'];

    protected function casts(): array
    {
        return [
            'dice' => 'encrypted:array',
            'nonce' => 'encrypted',
            'matched' => 'boolean',
            'resolved_at' => 'immutable_datetime',
        ];
    }
}
