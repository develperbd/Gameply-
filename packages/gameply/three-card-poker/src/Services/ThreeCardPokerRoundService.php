<?php

declare(strict_types=1);

namespace Gameply\ThreeCardPoker\Services;

use Gameply\ThreeCardPoker\Domain\DealerQualification;
use Gameply\ThreeCardPoker\Domain\DecisionScorer;
use Gameply\ThreeCardPoker\Domain\PokerDeck;
use Gameply\ThreeCardPoker\Domain\ThreeCardHandEvaluator;
use Gameply\ThreeCardPoker\Models\ThreeCardPokerAction;
use Gameply\ThreeCardPoker\Models\ThreeCardPokerEvent;
use Gameply\ThreeCardPoker\Models\ThreeCardPokerRound;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ThreeCardPokerRoundService
{
    public function createRound(string $playerId): ThreeCardPokerRound
    {
        return DB::transaction(function () use ($playerId): ThreeCardPokerRound {
            DB::table('three_card_poker_player_locks')->insertOrIgnore([
                'player_id' => $playerId,
                'created_at' => now(),
            ]);

            DB::table('three_card_poker_player_locks')
                ->where('player_id', $playerId)
                ->lockForUpdate()
                ->first();

            $roundsThisHour = ThreeCardPokerRound::query()
                ->where('player_id', $playerId)
                ->where('created_at', '>=', now()->subHour())
                ->count();

            if ($roundsThisHour >= (int) config('three-card-poker.max_rounds_per_hour', 30)) {
                throw ValidationException::withMessages(['round' => 'You have reached the practice round limit. Try again later.']);
            }

            $activeRound = ThreeCardPokerRound::query()
                ->where('player_id', $playerId)
                ->where('status', 'decision_open')
                ->lockForUpdate()
                ->first();

            if ($activeRound !== null) {
                throw ValidationException::withMessages(['round' => 'Resolve your current hand before starting another round.']);
            }

            $deck = PokerDeck::shuffled();
            $playerCards = array_slice($deck, 0, 3);
            $dealerCards = array_slice($deck, 3, 3);
            $round = ThreeCardPokerRound::query()->create([
                'uuid' => (string) Str::uuid(),
                'player_id' => $playerId,
                'status' => 'decision_open',
                'player_cards' => $playerCards,
                'dealer_up_card' => $dealerCards[0],
                'dealer_cards' => $dealerCards,
                'deck' => $deck,
                'deck_commitment' => PokerDeck::commitment($deck),
                'state_version' => 1,
            ]);

            $this->recordEvent($round, 'round.created', $playerId, [
                'deck_commitment' => $round->deck_commitment,
            ]);

            return $round->refresh();
        });
    }

    public function decide(
        ThreeCardPokerRound $round,
        string $playerId,
        string $decision,
        string $idempotencyKey,
        int $stateVersion,
    ): ThreeCardPokerRound {
        if ($decision !== 'continue' && $decision !== 'fold') {
            throw ValidationException::withMessages(['decision' => 'Choose continue or fold.']);
        }

        return DB::transaction(function () use ($round, $playerId, $decision, $idempotencyKey, $stateVersion): ThreeCardPokerRound {
            $locked = ThreeCardPokerRound::query()
                ->whereKey($round->getKey())
                ->where('player_id', $playerId)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = ThreeCardPokerAction::query()
                ->where('round_id', $locked->getKey())
                ->where('player_id', $playerId)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                if ($existing->decision !== $decision || (int) $existing->state_version !== $stateVersion) {
                    throw ValidationException::withMessages(['decision' => 'This idempotency key was already used for a different decision.']);
                }

                return $locked->refresh();
            }

            if ($locked->status !== 'decision_open') {
                throw ValidationException::withMessages(['round' => 'This round has already been resolved.']);
            }

            if ((int) $locked->state_version !== $stateVersion) {
                throw ValidationException::withMessages(['state_version' => 'The round changed. Refresh and try again.']);
            }

            ThreeCardPokerAction::query()->create([
                'round_id' => $locked->getKey(),
                'player_id' => $playerId,
                'decision' => $decision,
                'idempotency_key' => $idempotencyKey,
                'state_version' => $stateVersion,
                'created_at' => now(),
            ]);

            $playerEvaluation = ThreeCardHandEvaluator::evaluate($locked->player_cards);
            $dealerEvaluation = ThreeCardHandEvaluator::evaluate($locked->dealer_cards);
            $dealerQualifies = DealerQualification::qualifies($dealerEvaluation);
            $comparison = ThreeCardHandEvaluator::compare($playerEvaluation, $dealerEvaluation);
            $result = DecisionScorer::score($decision, $dealerQualifies, $comparison);
            $score = max(0, (int) config('three-card-poker.scores.'.$result['score_key'], 0));

            $locked->forceFill([
                'status' => 'resolved',
                'decision' => $decision,
                'dealer_qualifies' => $dealerQualifies,
                'player_category' => $playerEvaluation['category'],
                'dealer_category' => $dealerEvaluation['category'],
                'outcome' => $result['outcome'],
                'score_awarded' => $score,
                'resolved_at' => now(),
                'state_version' => $stateVersion + 1,
            ])->save();

            $this->recordEvent($locked, 'round.resolved', $playerId, [
                'decision' => $decision,
                'dealer_qualifies' => $dealerQualifies,
                'outcome' => $result['outcome'],
                'score_awarded' => $score,
            ]);

            return $locked->refresh();
        });
    }

    private function recordEvent(ThreeCardPokerRound $round, string $eventType, ?string $actorId, array $metadata = []): void
    {
        ThreeCardPokerEvent::query()->create([
            'round_id' => $round->getKey(),
            'event_type' => $eventType,
            'actor_id' => $actorId,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
