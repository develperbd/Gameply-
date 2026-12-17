<?php

namespace Gameply\TournamentManagement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tournament extends Model
{
    protected $fillable = [
        'public_id',
        'title',
        'description',
        'status',
        'max_participants',
        'minimum_participants',
        'registration_opens_at',
        'registration_closes_at',
        'starts_at',
        'started_at',
        'completed_at',
        'settings',
    ];

    public function getTable(): string
    {
        return (string) config('tournament-management.table_prefix', 'gameply_').'tournaments';
    }

    protected function casts(): array
    {
        return [
            'max_participants' => 'integer',
            'minimum_participants' => 'integer',
            'registration_opens_at' => 'immutable_datetime',
            'registration_closes_at' => 'immutable_datetime',
            'starts_at' => 'immutable_datetime',
            'started_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'settings' => 'array',
        ];
    }

    public function rounds(): HasMany
    {
        return $this->hasMany(TournamentRound::class);
    }

    public function matches(): HasMany
    {
        return $this->hasMany(TournamentMatch::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(TournamentParticipant::class);
    }
}
