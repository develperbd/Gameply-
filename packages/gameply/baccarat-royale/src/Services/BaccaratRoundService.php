<?php

declare(strict_types=1);

namespace Gameply\BaccaratRoyale\Services;

use Gameply\BaccaratRoyale\Domain\BaccaratHandValue;
use Gameply\BaccaratRoyale\Domain\BaccaratRules;
use Gameply\BaccaratRoyale\Domain\BaccaratShoe;
use Gameply\BaccaratRoyale\Models\BaccaratAction;
use Gameply\BaccaratRoyale\Models\BaccaratEvent;
use Gameply\BaccaratRoyale\Models\BaccaratRound;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class BaccaratRoundService
{
    public function createRound(string $playerId): BaccaratRound
    {
        return DB::transaction(function () use ($playerId): BaccaratRound {
            $roundsThisHour = BaccaratRound::query()
                ->where('player_id', $playerId)
                ->where('created_at', '>=', now()->subHour())
                ->count();

            if ($roundsThisHour >= (int) config('baccarat-royale.max_rounds_per_hour', 30)) {
                throw ValidationException::withMessages(['round' => 'You have reached the practice round limit. Try again later.']);
            }

            $activeRound = BaccaratRound::query()
                ->where('player_id', $playerId)
                ->whereIn('status', ['prediction_open', 'locked'])
                ->lockForUpdate()
                ->first();

            if ($activeRound !== null) {
                throw ValidationException::withMessages(['round' => 'Finish your current prediction before starting another round.']);
            }

            $shoe = BaccaratShoe::shuffled();
            $round = BaccaratRound::query()->create([
                'uuid' => (string) Str::uuid(),
                'player_id' => $playerId,
                'status' => 'prediction_open',
                'prediction' => null,
                'player_cards' => [],
                'banker_cards' => [],
                'shoe' => $shoe,
                'shoe_commitment' => BaccaratShoe::commitment($shoe),
                'draw_index' => 0,
                'state_version' => 1,
            ]);

            $this->recordEvent($round, 'round.created', $playerId, [
                'shoe_commitment' => $round->shoe_commitment,
            ]);

            return $round;
        });
    }

    public function submitPrediction(
        BaccaratRound $round,
        string $playerId,
        string $prediction,
        string $idempotencyKey,
        int $stateVersion,
    ): BaccaratRound {
        return DB::transaction(function () use ($round, $playerId, $prediction, $idempotencyKey, $stateVersion): BaccaratRound {
            $locked = BaccaratRound::query()
                ->whereKey($round->getKey())
                ->where('player_id', $playerId)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = BaccaratAction::query()
                ->where('round_id', $locked->getKey())
                ->where('player_id', $playerId)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                if ($existing->action !== 'predict:'.$prediction || (int) $existing->state_version !== $stateVersion) {
                    throw ValidationException::withMessages(['prediction' => 'This idempotency key was already used for a different prediction.']);
                }

                return $locked->refresh();
            }

            if ($locked->status !== 'prediction_open') {
                throw ValidationException::withMessages(['round' => 'This round is no longer accepting predictions.']);
            }

            if ((int) $locked->state_version !== $stateVersion) {
                throw ValidationException::withMessages(['state_version' => 'The round changed. Refresh and try again.']);
            }

            if (in_array($prediction, ['player', 'banker', 'tie'], true) === false) {
                throw ValidationException::withMessages(['prediction' => 'Choose Player, Banker, or Tie.']);
            }

            BaccaratAction::query()->create([
                'round_id' => $locked->getKey(),
                'player_id' => $playerId,
                'action' => 'predict:'.$prediction,
                'idempotency_key' => $idempotencyKey,
                'state_version' => $stateVersion,
                'created_at' => now(),
            ]);

            $this->recordEvent($locked, 'prediction.locked', $playerId, ['prediction' => $prediction]);

            $shoe = $locked->shoe;
            $drawIndex = 0;
            $playerFirstCard = BaccaratShoe::draw($shoe, $drawIndex++);
            $bankerFirstCard = BaccaratShoe::draw($shoe, $drawIndex++);
            $playerSecondCard = BaccaratShoe::draw($shoe, $drawIndex++);
            $bankerSecondCard = BaccaratShoe::draw($shoe, $drawIndex++);
            $playerCards = [$playerFirstCard, $playerSecondCard];
            $bankerCards = [$bankerFirstCard, $bankerSecondCard];

            $playerInitialTotal = BaccaratHandValue::total($playerCards);
            $bankerInitialTotal = BaccaratHandValue::total($bankerCards);
            $playerThirdValue = null;

            if (BaccaratRules::hasNatural($playerCards, $bankerCards) === false) {
                if (BaccaratRules::playerShouldDraw($playerInitialTotal)) {
                    $playerThird = BaccaratShoe::draw($shoe, $drawIndex++);
                    $playerCards[] = $playerThird;
                    $playerThirdValue = BaccaratHandValue::cardValue($playerThird);
                }

                if (BaccaratRules::bankerShouldDraw($bankerInitialTotal, $playerThirdValue)) {
                    $bankerCards[] = BaccaratShoe::draw($shoe, $drawIndex++);
                }
            }

            $playerTotal = BaccaratHandValue::total($playerCards);
            $bankerTotal = BaccaratHandValue::total($bankerCards);
            $outcome = BaccaratRules::outcome($playerTotal, $bankerTotal);
            $score = $prediction === $outcome
                ? (int) config('baccarat-royale.'.$outcome.'_score', $outcome === 'tie' ? 800 : 100)
                : 0;

            $locked->forceFill([
                'status' => 'settled',
                'prediction' => $prediction,
                'player_cards' => $playerCards,
                'banker_cards' => $bankerCards,
                'draw_index' => $drawIndex,
                'player_total' => $playerTotal,
                'banker_total' => $bankerTotal,
                'outcome' => $outcome,
                'score_awarded' => $score,
                'settled_at' => now(),
                'state_version' => $stateVersion + 2,
            ])->save();

            $this->recordEvent($locked, 'round.settled', $playerId, [
                'outcome' => $outcome,
                'player_total' => $playerTotal,
                'banker_total' => $bankerTotal,
                'score_awarded' => $score,
            ]);

            return $locked->refresh();
        });
    }

    private function recordEvent(BaccaratRound $round, string $eventType, ?string $actorId, array $metadata = []): void
    {
        BaccaratEvent::query()->create([
            'round_id' => $round->getKey(),
            'event_type' => $eventType,
            'actor_id' => $actorId,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
