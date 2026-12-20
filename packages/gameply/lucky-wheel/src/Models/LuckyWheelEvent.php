<?php

declare(strict_types=1);

namespace Gameply\LuckyWheel\Models;

use Illuminate\Database\Eloquent\Model;

final class LuckyWheelEvent extends Model
{
    public $timestamps = false;

    protected $table = 'lucky_wheel_events';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }
}
