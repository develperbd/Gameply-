<?php

namespace Gameply\TournamentManagement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TournamentParticipant extends Model
{
    protected $fillable = [
        'tournament_id',
        'participant_ref',
        'display_name',
        'status',
        'metadata',
        'registered_at',
    ];

    public function getTable(): string
    {
        return (string) config('tournament-management.table_prefix', 'gameply_').'tournament_participants';
    }

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'registered_at' => 'immutable_datetime',
        ];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }
}
