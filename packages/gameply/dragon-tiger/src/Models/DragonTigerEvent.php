<?php

declare(strict_types=1);

namespace Gameply\DragonTiger\Models;

use Illuminate\Database\Eloquent\Model;

final class DragonTigerEvent extends Model
{
    public $timestamps = false;

    protected $table = 'dragon_tiger_events';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }
}
