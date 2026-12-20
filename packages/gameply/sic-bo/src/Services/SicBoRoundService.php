<?php

declare(strict_types=1);

namespace Gameply\SicBo\Services;

use Gameply\SicBo\Domain\DiceRoll;
use Gameply\SicBo\Domain\SicBoPrediction;
use Gameply\SicBo\Domain\SicBoScorer;
use Gameply\SicBo\Models\SicBoAction;
use Gameply\SicBo\Models\SicBoEvent;
use Gameply\SicBo\Models\SicBoRound;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class SicBoRoundService
{
    public function createRound(string $playerId): SicBoRound
    {
        return DB::transaction(function () use ($playerId): SicBoRound {
            DB::table('sic_bo_player_locks')->insertOrIgnore([
                'player_id' => $playerId,
                'created_at' => now(),
            ]);

            DB::table('sic_bo_player_locks')
                ->where('player_id', $playerId)
                ->lockForUpdate()
                ->first();

            $roundsThisHour = SicBoRound::query()
                ->where('player_id', $playerId)
                ->where('created_at', '>=', now()->subHour())
                ->count();

            if ($roundsThisHour >= (int) config('sic-bo.max_rounds_per_hour', 30)) {
                throw ValidationException::withMessages(['round' => 'You have reached the practice round limit. Try again later.']);
            }

            $activeRound = SicBoRound::query()
                ->where('player_id', $playerId)
                ->where('status', 'prediction_open')
                ->lockForUpdate()
                ->first();

            if ($activeRound !== null) {
                throw ValidationException::withMessages(['round' => 'Submit your current prediction before starting another round.']);
            }

            $uuid = (string) Str::uuid();
            $nonce = bin2hex(random_bytes(32));
            $dice = DiceRoll::generate();
            $round = SicBoRound::query()->create([
                'uuid' => $uuid,
                'player_id' => $playerId,
                'status' => 'prediction_open',
                'dice' => $dice,
                'nonce' => $nonce,
                'commitment' => DiceRoll::commitment($uuid, $nonce, $dice),
                'state_version' => 1,
            ]);

            $this->recordEvent($round, 'round.created', $playerId, [
                'commitment' => $round->commitment,
            ]);

            return $round->refresh();
        });
    }

    public function predict(
        SicBoRound $round,
        string $playerId,
        string $predictionType,
        ?int $predictionValue,
        string $idempotencyKey,
        int $stateVersion,
    ): SicBoRound {
        try {
            SicBoPrediction::validate($predictionType, $predictionValue);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['prediction' => $exception->getMessage()]);
        }

        return DB::transaction(function () use ($round, $playerId, $predictionType, $predictionValue, $idempotencyKey, $stateVersion): SicBoRound {
            $locked = SicBoRound::query()
                ->whereKey($round->getKey())
                ->where('player_id', $playerId)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = SicBoAction::query()
                ->where('round_id', $locked->getKey())
                ->where('player_id', $playerId)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                if ($existing->prediction_type !== $predictionType
                    || $existing->prediction_value !== $predictionValue
                    || (int) $existing->state_version !== $stateVersion) {
                    throw ValidationException::withMessages(['prediction' => 'This idempotency key was already used for a different prediction.']);
                }

                return $locked->refresh();
            }

            if ($locked->status !== 'prediction_open') {
                throw ValidationException::withMessages(['round' => 'This round has already been resolved.']);
            }

            if ((int) $locked->state_version !== $stateVersion) {
                throw ValidationException::withMessages(['state_version' => 'The round changed. Refresh and try again.']);
            }

            SicBoAction::query()->create([
                'round_id' => $locked->getKey(),
                'player_id' => $playerId,
                'prediction_type' => $predictionType,
                'prediction_value' => $predictionValue,
                'idempotency_key' => $idempotencyKey,
                'state_version' => $stateVersion,
                'created_at' => now(),
            ]);

            $matched = SicBoPrediction::matches($locked->dice, $predictionType, $predictionValue);
            $score = SicBoScorer::score($predictionType, $matched);
            $locked->forceFill([
                'status' => 'resolved',
                'prediction_type' => $predictionType,
                'prediction_value' => $predictionValue,
                'dice_sum' => DiceRoll::sum($locked->dice),
                'matched' => $matched,
                'score_awarded' => $score,
                'resolved_at' => now(),
                'state_version' => $stateVersion + 1,
            ])->save();

            $this->recordEvent($locked, 'round.resolved', $playerId, [
                'prediction_type' => $predictionType,
                'prediction_value' => $predictionValue,
                'matched' => $matched,
                'score_awarded' => $score,
            ]);

            return $locked->refresh();
        });
    }

    private function recordEvent(SicBoRound $round, string $eventType, ?string $actorId, array $metadata = []): void
    {
        SicBoEvent::query()->create([
            'round_id' => $round->getKey(),
            'event_type' => $eventType,
            'actor_id' => $actorId,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
