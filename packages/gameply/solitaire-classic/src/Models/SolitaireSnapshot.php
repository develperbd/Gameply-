<?php

declare(strict_types=1);

namespace Gameply\SolitaireClassic\Models;

use Illuminate\Database\Eloquent\Model;

final class SolitaireSnapshot extends Model
{
    public $timestamps = false;

    protected $table = 'solitaire_classic_snapshots';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'state' => 'encrypted:array',
            'created_at' => 'immutable_datetime',
        ];
    }
}
