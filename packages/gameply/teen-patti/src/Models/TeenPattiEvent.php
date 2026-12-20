<?php

declare(strict_types=1);

namespace Gameply\TeenPatti\Models;

use Illuminate\Database\Eloquent\Model;

final class TeenPattiEvent extends Model
{
    public $timestamps = false;

    protected $table = 'teen_patti_events';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }
}
