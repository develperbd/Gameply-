<?php

declare(strict_types=1);

namespace Gameply\KenoStars\Models;

use Illuminate\Database\Eloquent\Model;

final class KenoStarsEvent extends Model
{
    public $timestamps = false;

    protected $table = 'keno_stars_events';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }
}
