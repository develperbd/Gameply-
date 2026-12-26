<?php

declare(strict_types=1);

namespace Gameply\SolitaireClassic\Models;

use Illuminate\Database\Eloquent\Model;

final class SolitaireGame extends Model
{
    protected $table = 'solitaire_classic_games';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'deck' => 'encrypted:array',
            'nonce' => 'encrypted',
            'state' => 'encrypted:array',
            'initial_state' => 'encrypted:array',
            'allow_foundation_return' => 'boolean',
            'moves_count' => 'integer',
            'state_version' => 'integer',
            'snapshot_sequence' => 'integer',
            'elapsed_seconds' => 'integer',
            'started_at' => 'immutable_datetime',
            'resolved_at' => 'immutable_datetime',
        ];
    }
}
