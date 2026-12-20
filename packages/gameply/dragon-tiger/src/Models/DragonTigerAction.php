<?php

declare(strict_types=1);

namespace Gameply\DragonTiger\Models;

use Illuminate\Database\Eloquent\Model;

final class DragonTigerAction extends Model
{
    public $timestamps = false;

    protected $table = 'dragon_tiger_actions';

    protected $guarded = ['id'];
}
