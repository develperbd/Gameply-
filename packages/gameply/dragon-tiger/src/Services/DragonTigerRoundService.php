<?php

declare(strict_types=1);

namespace Gameply\DragonTiger\Services;

use Gameply\DragonTiger\Domain\CardDeck;
use Gameply\DragonTiger\Domain\DragonTigerPrediction;
use Gameply\DragonTiger\Domain\DragonTigerResult;
use Gameply\DragonTiger\Domain\PracticeScorer;
use Gameply\DragonTiger\Models\DragonTigerAction;
use Gameply\DragonTiger\Models\DragonTigerEvent;
use Gameply\DragonTiger\Models\DragonTigerRound;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class DragonTigerRoundService
{
    public function createRound(string $playerId): DragonTigerRound
    {
        return DB::transaction(function () use ($playerId): DragonTigerRound {
            DB::table('dragon_tiger_player_locks')->insertOrIgnore([
                'player_id' => $playerId,
                'created_at' => now(),
            ]);

            DB::table('dragon_tiger_player_locks')
                ->where('player_id', $playerId)
                ->lockForUpdate()
                ->first();

            $roundsThisHour = DragonTigerRound::query()
                ->where('player_id', $playerId)
                ->where('created_at', '>=', now()->subHour())
                ->count();

            if ($roundsThisHour >= (int) config('dragon-tiger.max_rounds_per_hour', 30)) {
                throw ValidationException::withMessages(['round' => 'You have reached the practice round limit. Try again later.']);
            }

            $activeRound = DragonTigerRound::query()
                ->where('player_id', $playerId)
                ->where('status', 'prediction_open')
                ->lockForUpdate()
                ->first();

            if ($activeRound !== null) {
                throw ValidationException::withMessages(['round' => 'Submit your current prediction before starting another round.']);
            }

            $deck = CardDeck::shuffled();
            $dragonCard = $deck[0];
            $tigerCard = $deck[1];
            $uuid = (string) Str::uuid();
            $nonce = bin2hex(random_bytes(32));
            $round = DragonTigerRound::query()->create([
                'uuid' => $uuid,
                'player_id' => $playerId,
                'status' => 'prediction_open',
                'dragon_card' => $dragonCard,
                'tiger_card' => $tigerCard,
                'deck' => $deck,
                'nonce' => $nonce,
                'commitment' => CardDeck::commitment($uuid, $nonce, $dragonCard, $tigerCard),
                'state_version' => 1,
            ]);

            $this->recordEvent($round, 'round.created', $playerId, [
                'commitment' => $round->commitment,
            ]);

            return $round->refresh();
        });
    }

    public function predict(
        DragonTigerRound $round,
        string $playerId,
        string $prediction,
        string $idempotencyKey,
        int $stateVersion,
    ): DragonTigerRound {
        try {
            DragonTigerPrediction::validate($prediction);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['prediction' => $exception->getMessage()]);
        }

        return DB::transaction(function () use ($round, $playerId, $prediction, $idempotencyKey, $stateVersion): DragonTigerRound {
            $locked = DragonTigerRound::query()
                ->whereKey($round->getKey())
                ->where('player_id', $playerId)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = DragonTigerAction::query()
                ->where('round_id', $locked->getKey())
                ->where('player_id', $playerId)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                if ($existing->prediction !== $prediction || (int) $existing->state_version !== $stateVersion) {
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

            DragonTigerAction::query()->create([
                'round_id' => $locked->getKey(),
                'player_id' => $playerId,
                'prediction' => $prediction,
                'idempotency_key' => $idempotencyKey,
                'state_version' => $stateVersion,
                'created_at' => now(),
            ]);

            $winner = DragonTigerResult::winner($locked->dragon_card, $locked->tiger_card);
            $matched = DragonTigerPrediction::matches($prediction, $winner);
            $score = PracticeScorer::score($prediction, $matched);

            $locked->forceFill([
                'status' => 'resolved',
                'prediction' => $prediction,
                'winner' => $winner,
                'dragon_rank' => CardDeck::rankValue($locked->dragon_card['rank']),
                'tiger_rank' => CardDeck::rankValue($locked->tiger_card['rank']),
                'matched' => $matched,
                'score_awarded' => $score,
                'resolved_at' => now(),
                'state_version' => $stateVersion + 1,
            ])->save();

            $this->recordEvent($locked, 'round.resolved', $playerId, [
                'prediction' => $prediction,
                'winner' => $winner,
                'matched' => $matched,
                'score_awarded' => $score,
            ]);

            return $locked->refresh();
        });
    }

    private function recordEvent(DragonTigerRound $round, string $eventType, ?string $actorId, array $metadata = []): void
    {
        DragonTigerEvent::query()->create([
            'round_id' => $round->getKey(),
            'event_type' => $eventType,
            'actor_id' => $actorId,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
