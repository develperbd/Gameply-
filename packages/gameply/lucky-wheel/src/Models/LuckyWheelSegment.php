<?php

declare(strict_types=1);

namespace Gameply\LuckyWheel\Models;

use Illuminate\Database\Eloquent\Model;

final class LuckyWheelSegment extends Model
{
    protected $table = 'lucky_wheel_segments';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
