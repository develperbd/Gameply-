<?php

declare(strict_types=1);

namespace Gameply\LuckyWheel\Models;

use Illuminate\Database\Eloquent\Model;

final class LuckyWheelAction extends Model
{
    public $timestamps = false;

    protected $table = 'lucky_wheel_actions';

    protected $guarded = ['id'];
}
