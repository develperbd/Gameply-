<?php

declare(strict_types=1);

namespace Gameply\RoyalRoulette\Services;

use Gameply\RoyalRoulette\Domain\RouletteWheel;
use Gameply\RoyalRoulette\Models\RoulettePrediction;
use Gameply\RoyalRoulette\Models\RouletteRound;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class RouletteRoundService
{
    public function createRound(int $durationSeconds = 60): RouletteRound
    {
        if ($durationSeconds < 10 || $durationSeconds > 3600) {

            throw ValidationException::withMessages(['duration' => 'Round duration must be between 10 and 3600 seconds.']);
        }

        return DB::transaction(function () use ($durationSeconds): RouletteRound {
            $activeRound = RouletteRound::query()
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();

            if ($activeRound !== null) {
                throw ValidationException::withMessages(['round' => 'Resolve the current round before opening another one.']);
            }

            $uuid = (string) Str::uuid();
            $seed = bin2hex(random_bytes(32));
            $result = random_int(0, 36);
            $commitment = hash('sha256', implode('|', ['gameply.royal-roulette.v1', $uuid, $seed, (string) $result]));

            return RouletteRound::query()->create([
                'uuid' => $uuid, 'status' => 'open', 'commitment' => $commitment,
                'secret_seed' => $seed, 'result' => $result,
                'opens_at' => now(), 'closes_at' => now()->addSeconds($durationSeconds),
            ]);
        });
    }

    public function submitPrediction(RouletteRound $round, string $playerId, string $idempotencyKey, array $selections, int $maximumSelections = 12): RoulettePrediction
    {
        if ($round->status !== 'open' || now()->greaterThanOrEqualTo($round->closes_at)) {

            throw ValidationException::withMessages(['round' => 'This round is no longer accepting predictions.']);
        }
        if (count($selections) < 1 || count($selections) > $maximumSelections) {

            throw ValidationException::withMessages(['selections' => 'Selection count is outside the allowed range.']);
        }

        $normalized = [];
        foreach ($selections as $selection) {
            $type = $selection['type'] ?? null;
            $value = $selection['value'] ?? null;
            $valid = match ($type) {
                'number' => filter_var($value, FILTER_VALIDATE_INT) !== false && (int) $value >= 0 && (int) $value <= 36,
                'color' => in_array($value, ['red', 'black'], true),
                'parity' => in_array($value, ['odd', 'even'], true),
                'range' => in_array($value, ['low', 'high'], true),
                'dozen', 'column' => filter_var($value, FILTER_VALIDATE_INT) !== false && (int) $value >= 1 && (int) $value <= 3,
                default => false,
            };
            if ($valid === false) {

                throw ValidationException::withMessages(['selections' => 'One or more selections are invalid.']);
            }
            $normalized[] = ['type' => $type, 'value' => in_array($type, ['number', 'dozen', 'column'], true) ? (int) $value : $value];
        }

        return DB::transaction(function () use ($round, $playerId, $idempotencyKey, $normalized): RoulettePrediction {
            $locked = RouletteRound::query()->lockForUpdate()->findOrFail($round->getKey());
            if ($locked->status !== 'open' || now()->greaterThanOrEqualTo($locked->closes_at)) {

                throw ValidationException::withMessages(['round' => 'This round is no longer accepting predictions.']);
            }
            $existing = RoulettePrediction::query()
                ->where('round_id', $locked->getKey())
                ->where('player_id', $playerId)
                ->first();

            if ($existing) {
                if ($existing->idempotency_key === $idempotencyKey && $existing->selections === $normalized) {

                    return $existing;
                }

                throw ValidationException::withMessages(['prediction' => 'A prediction has already been submitted for this player and round.']);
            }

            return RoulettePrediction::query()->create([
                'round_id' => $locked->getKey(),
                'player_id' => $playerId,
                'idempotency_key' => $idempotencyKey,
                'selections' => $normalized,
            ]);
        });
    }

    public function resolve(RouletteRound $round): RouletteRound
    {
        return DB::transaction(function () use ($round): RouletteRound {
            $locked = RouletteRound::query()->lockForUpdate()->findOrFail($round->getKey());
            if ($locked->status === 'resolved') {

                return $locked;
            }
            if ($locked->status !== 'open' || now()->lessThan($locked->closes_at)) {

                throw ValidationException::withMessages(['round' => 'The round cannot be resolved yet.']);
            }

            $result = (int) $locked->result;

            $locked->forceFill(['status' => 'resolved', 'resolved_at' => now()])->save();
            $locked->predictions()->each(function (RoulettePrediction $prediction) use ($result): void {
                $outcomes = array_map(static fn (array $selection): array => [
                    ...$selection, 'correct' => RouletteWheel::matches($selection, $result),
                ], $prediction->selections);
                $prediction->forceFill(['outcomes' => $outcomes])->save();
            });

            return $locked->refresh();
        });
    }
}
