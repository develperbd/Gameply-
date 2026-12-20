<?php

declare(strict_types=1);

namespace Gameply\RoyalRoulette\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RouletteRound extends Model
{
    protected $table = 'royal_roulette_rounds';

    protected $guarded = ['id'];

    protected $hidden = ['secret_seed'];

    protected function casts(): array
    {
        return [
            'opens_at' => 'immutable_datetime',
            'closes_at' => 'immutable_datetime',
            'resolved_at' => 'immutable_datetime',
            'result' => 'integer',
            'secret_seed' => 'encrypted',
        ];
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(RoulettePrediction::class, 'round_id');
    }
}
