<?php

declare(strict_types=1);

namespace Gameply\TeenPatti\Services;

use Gameply\TeenPatti\Domain\TeenPattiComparison;
use Gameply\TeenPatti\Domain\TeenPattiDecisionScorer;
use Gameply\TeenPatti\Domain\TeenPattiDeck;
use Gameply\TeenPatti\Domain\TeenPattiHandEvaluator;
use Gameply\TeenPatti\Models\TeenPattiAction;
use Gameply\TeenPatti\Models\TeenPattiEvent;
use Gameply\TeenPatti\Models\TeenPattiRound;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class TeenPattiRoundService
{
    public function createRound(string $playerId): TeenPattiRound
    {
        return DB::transaction(function () use ($playerId): TeenPattiRound {
            DB::table('teen_patti_player_locks')->insertOrIgnore([
                'player_id' => $playerId,
                'created_at' => now(),
            ]);

            DB::table('teen_patti_player_locks')
                ->where('player_id', $playerId)
                ->lockForUpdate()
                ->first();

            $roundsThisHour = TeenPattiRound::query()
                ->where('player_id', $playerId)
                ->where('created_at', '>=', now()->subHour())
                ->count();

            if ($roundsThisHour >= (int) config('teen-patti.max_rounds_per_hour', 30)) {
                throw ValidationException::withMessages(['round' => 'You have reached the practice round limit. Try again later.']);
            }

            $activeRound = TeenPattiRound::query()
                ->where('player_id', $playerId)
                ->where('status', 'decision_open')
                ->lockForUpdate()
                ->first();

            if ($activeRound !== null) {
                throw ValidationException::withMessages(['round' => 'Complete your current Showdown or Fold decision before starting another round.']);
            }

            $deck = TeenPattiDeck::shuffled();
            $playerCards = array_slice($deck, 0, 3);
            $dealerCards = array_slice($deck, 3, 3);
            $uuid = (string) Str::uuid();
            $nonce = bin2hex(random_bytes(32));
            $round = TeenPattiRound::query()->create([
                'uuid' => $uuid,
                'player_id' => $playerId,
                'status' => 'decision_open',
                'player_cards' => $playerCards,
                'dealer_cards' => $dealerCards,
                'deck' => $deck,
                'nonce' => $nonce,
                'commitment' => TeenPattiDeck::commitment($uuid, $nonce, $playerCards, $dealerCards),
                'state_version' => 1,
            ]);

            $this->recordEvent($round, 'round.created', $playerId, [
                'commitment' => $round->commitment,
            ]);

            return $round->refresh();
        });
    }

    public function decide(
        TeenPattiRound $round,
        string $playerId,
        string $decision,
        string $idempotencyKey,
        int $stateVersion,
    ): TeenPattiRound {
        if (in_array($decision, ['showdown', 'fold'], true) === false) {
            throw ValidationException::withMessages(['decision' => 'Choose Showdown or Fold.']);
        }

        return DB::transaction(function () use ($round, $playerId, $decision, $idempotencyKey, $stateVersion): TeenPattiRound {
            $locked = TeenPattiRound::query()
                ->whereKey($round->getKey())
                ->where('player_id', $playerId)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = TeenPattiAction::query()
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

            TeenPattiAction::query()->create([
                'round_id' => $locked->getKey(),
                'player_id' => $playerId,
                'decision' => $decision,
                'idempotency_key' => $idempotencyKey,
                'state_version' => $stateVersion,
                'created_at' => now(),
            ]);

            $playerHand = TeenPattiHandEvaluator::evaluate($locked->player_cards);
            $dealerHand = TeenPattiHandEvaluator::evaluate($locked->dealer_cards);
            $winner = TeenPattiComparison::winner($playerHand, $dealerHand);
            $outcome = TeenPattiDecisionScorer::outcome($decision, $winner);
            $score = TeenPattiDecisionScorer::score($decision, $winner);
            $matched = in_array($outcome, ['player_win', 'tie', 'good_fold'], true);

            $locked->forceFill([
                'status' => 'resolved',
                'decision' => $decision,
                'winner' => $winner,
                'outcome' => $outcome,
                'player_category' => $playerHand['category'],
                'dealer_category' => $dealerHand['category'],
                'player_strength' => $playerHand['strength'],
                'dealer_strength' => $dealerHand['strength'],
                'matched' => $matched,
                'score_awarded' => $score,
                'resolved_at' => now(),
                'state_version' => $stateVersion + 1,
            ])->save();

            $this->recordEvent($locked, 'round.resolved', $playerId, [
                'decision' => $decision,
                'winner' => $winner,
                'outcome' => $outcome,
                'score_awarded' => $score,
            ]);

            return $locked->refresh();
        });
    }

    private function recordEvent(TeenPattiRound $round, string $eventType, ?string $actorId, array $metadata = []): void
    {
        TeenPattiEvent::query()->create([
            'round_id' => $round->getKey(),
            'event_type' => $eventType,
            'actor_id' => $actorId,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
