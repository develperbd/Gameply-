<?php

declare(strict_types=1);

namespace Gameply\BaccaratRoyale\Models;

use Illuminate\Database\Eloquent\Model;

final class BaccaratEvent extends Model
{
    public $timestamps = false;

    protected $table = 'baccarat_events';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }
}
