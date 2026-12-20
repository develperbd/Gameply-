<?php

declare(strict_types=1);

namespace Gameply\RoyalRoulette\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoulettePrediction extends Model
{
    protected $table = 'royal_roulette_predictions';
    protected $guarded = ['id', 'round_id', 'player_id', 'idempotency_key'];

    protected function casts(): array
    {
        return ['selections' => 'array', 'outcomes' => 'array'];
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(RouletteRound::class, 'round_id');
    }
}
