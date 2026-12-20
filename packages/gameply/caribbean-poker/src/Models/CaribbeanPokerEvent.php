<?php

declare(strict_types=1);

namespace Gameply\CaribbeanPoker\Models;

use Illuminate\Database\Eloquent\Model;

final class CaribbeanPokerEvent extends Model
{
    public $timestamps = false;

    protected $table = 'caribbean_poker_events';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }
}
