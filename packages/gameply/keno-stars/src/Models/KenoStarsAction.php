<?php

declare(strict_types=1);

namespace Gameply\KenoStars\Models;

use Illuminate\Database\Eloquent\Model;

final class KenoStarsAction extends Model
{
    public $timestamps = false;

    protected $table = 'keno_stars_actions';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['player_picks' => 'array'];
    }
}
