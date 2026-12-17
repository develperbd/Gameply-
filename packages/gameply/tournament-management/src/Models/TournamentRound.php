<?php

namespace Gameply\TournamentManagement\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TournamentRound extends Model
{
    protected $fillable = ['tournament_id', 'round_number', 'title', 'status'];

    public function getTable(): string
    {
        return (string) config('tournament-management.table_prefix', 'gameply_').'tournament_rounds';
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function matches(): HasMany
    {
        return $this->hasMany(TournamentMatch::class, 'round_id');
    }
}
