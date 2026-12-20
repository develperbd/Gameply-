<?php

declare(strict_types=1);

namespace Gameply\RoyalRoulette\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class RouletteEvent extends Model
{
    public $timestamps = false;

    protected $table = 'royal_roulette_events';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(RouletteRound::class, 'round_id');
    }
}
