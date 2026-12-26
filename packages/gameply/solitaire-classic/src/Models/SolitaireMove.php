<?php

declare(strict_types=1);

namespace Gameply\SolitaireClassic\Models;

use Illuminate\Database\Eloquent\Model;

final class SolitaireMove extends Model
{
    public $timestamps = false;

    protected $table = 'solitaire_classic_moves';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'card_ids' => 'array',
            'before_state' => 'encrypted:array',
            'after_state' => 'encrypted:array',
            'metadata' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }
}
