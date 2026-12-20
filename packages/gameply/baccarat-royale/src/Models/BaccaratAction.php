<?php

declare(strict_types=1);

namespace Gameply\BaccaratRoyale\Models;

use Illuminate\Database\Eloquent\Model;

final class BaccaratAction extends Model
{
    public $timestamps = false;

    protected $table = 'baccarat_actions';

    protected $guarded = ['id'];
}
