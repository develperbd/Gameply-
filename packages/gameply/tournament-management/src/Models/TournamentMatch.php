<?php

namespace Gameply\TournamentManagement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TournamentMatch extends Model
{
    protected $fillable = [
        'tournament_id',
        'round_id',
        'match_number',
        'participant_one_id',
        'participant_two_id',
        'winner_participant_id',
        'participant_one_score',
        'participant_two_score',
        'status',
        'scheduled_at',
        'completed_at',
    ];

    public function getTable(): string
    {
        return (string) config('tournament-management.table_prefix', 'gameply_').'tournament_matches';
    }

    protected function casts(): array
    {
        return [
            'match_number' => 'integer',
            'participant_one_score' => 'integer',
            'participant_two_score' => 'integer',
            'scheduled_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
        ];
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(TournamentRound::class, 'round_id');
    }

    public function participantOne(): BelongsTo
    {
        return $this->belongsTo(TournamentParticipant::class, 'participant_one_id');
    }

    public function participantTwo(): BelongsTo
    {
        return $this->belongsTo(TournamentParticipant::class, 'participant_two_id');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(TournamentParticipant::class, 'winner_participant_id');
    }
}
