<?php

declare(strict_types=1);

namespace Gameply\SicBo\Models;

use Illuminate\Database\Eloquent\Model;

final class SicBoEvent extends Model
{
    public $timestamps = false;

    protected $table = 'sic_bo_events';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }
}
