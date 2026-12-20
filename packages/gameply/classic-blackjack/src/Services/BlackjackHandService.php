<?php

declare(strict_types=1);

namespace Gameply\ClassicBlackjack\Services;

use Gameply\ClassicBlackjack\Domain\BlackjackRules;
use Gameply\ClassicBlackjack\Domain\Deck;
use Gameply\ClassicBlackjack\Domain\HandValue;
use Gameply\ClassicBlackjack\Models\BlackjackAction;
use Gameply\ClassicBlackjack\Models\BlackjackEvent;
use Gameply\ClassicBlackjack\Models\BlackjackHand;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class BlackjackHandService
{
    public function createHand(string $playerId): BlackjackHand
    {
        return DB::transaction(function () use ($playerId): BlackjackHand {
            $handsThisHour = BlackjackHand::query()
                ->where('player_id', $playerId)
                ->where('created_at', '>=', now()->subHour())
                ->count();

            if ($handsThisHour >= (int) config('classic-blackjack.max_hands_per_hour', 30)) {
                throw ValidationException::withMessages(['hand' => 'You have reached the practice hand limit. Try again later.']);
            }

            $activeHand = BlackjackHand::query()
                ->where('player_id', $playerId)
                ->whereIn('status', ['player_turn', 'dealer_turn'])
                ->lockForUpdate()
                ->first();

            if ($activeHand !== null) {
                throw ValidationException::withMessages(['hand' => 'Finish your current hand before starting another one.']);
            }

            $deck = Deck::shuffled();
            $playerCards = [$deck[0], $deck[2]];
            $dealerCards = [$deck[1], $deck[3]];

            $hand = BlackjackHand::query()->create([
                'uuid' => (string) Str::uuid(),
                'player_id' => $playerId,
                'status' => 'player_turn',
                'player_cards' => $playerCards,
                'dealer_cards' => $dealerCards,
                'deck' => $deck,
                'deck_commitment' => Deck::commitment($deck),
                'deck_index' => 4,
                'state_version' => 1,
                'score_multiplier' => 1,
            ]);

            $this->recordEvent($hand, 'hand.created', $playerId, [
                'deck_commitment' => $hand->deck_commitment,
            ]);

            $playerNatural = HandValue::calculate($playerCards)['blackjack'];
            $dealerNatural = HandValue::calculate($dealerCards)['blackjack'];

            if ($playerNatural || $dealerNatural) {
                $this->settle($hand, $playerId, false);
            }

            return $hand->refresh();
        });
    }

    public function applyAction(
        BlackjackHand $hand,
        string $playerId,
        string $action,
        string $idempotencyKey,
        int $stateVersion,
    ): BlackjackHand {
        return DB::transaction(function () use ($hand, $playerId, $action, $idempotencyKey, $stateVersion): BlackjackHand {
            $locked = BlackjackHand::query()
                ->whereKey($hand->getKey())
                ->where('player_id', $playerId)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = BlackjackAction::query()
                ->where('hand_id', $locked->getKey())
                ->where('player_id', $playerId)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                if ($existing->action !== $action || (int) $existing->state_version !== $stateVersion) {
                    throw ValidationException::withMessages(['action' => 'This idempotency key was already used for a different action.']);
                }

                return $locked->refresh();
            }

            if ($locked->status !== 'player_turn') {
                throw ValidationException::withMessages(['hand' => 'This hand is not accepting player actions.']);
            }

            if ((int) $locked->state_version !== $stateVersion) {
                throw ValidationException::withMessages(['state_version' => 'The hand changed. Refresh and try again.']);
            }

            if (in_array($action, ['hit', 'stand', 'double'], true) === false) {
                throw ValidationException::withMessages(['action' => 'Choose hit, stand, or double challenge.']);
            }

            if ($action === 'double' && count($locked->player_cards) !== 2) {
                throw ValidationException::withMessages(['action' => 'Double challenge is available only on the first decision.']);
            }

            BlackjackAction::query()->create([
                'hand_id' => $locked->getKey(),
                'player_id' => $playerId,
                'action' => $action,
                'idempotency_key' => $idempotencyKey,
                'state_version' => $stateVersion,
                'created_at' => now(),
            ]);

            $playerCards = $locked->player_cards;
            $deck = $locked->deck;
            $deckIndex = (int) $locked->deck_index;
            $scoreMultiplier = (int) $locked->score_multiplier;

            if ($action === 'hit' || $action === 'double') {
                $playerCards[] = Deck::draw($deck, $deckIndex);
                $deckIndex++;
            }

            if ($action === 'double') {
                $scoreMultiplier = 2;
            }

            $this->recordEvent($locked, 'player.'.$action, $playerId, [
                'state_version' => $stateVersion,
                'player_total' => HandValue::calculate($playerCards)['total'],
            ]);

            $locked->forceFill([
                'player_cards' => $playerCards,
                'deck_index' => $deckIndex,
                'score_multiplier' => $scoreMultiplier,
                'state_version' => $stateVersion + 1,
            ])->save();

            $playerValue = HandValue::calculate($playerCards);
            $mustSettle = $action === 'stand'
                || $action === 'double'
                || $playerValue['bust']
                || $playerValue['total'] === 21;

            if ($mustSettle) {
                $this->settle($locked, $playerId, $playerValue['bust'] === false);
            }

            return $locked->refresh();
        });
    }

    private function settle(BlackjackHand $hand, ?string $actorId, bool $playDealer): void
    {
        $dealerCards = $hand->dealer_cards;
        $deck = $hand->deck;
        $deckIndex = (int) $hand->deck_index;

        if ($playDealer) {
            while (BlackjackRules::dealerShouldHit($dealerCards)) {
                $dealerCards[] = Deck::draw($deck, $deckIndex);
                $deckIndex++;
            }
        }

        $result = BlackjackRules::result($hand->player_cards, $dealerCards);
        $baseScore = (int) config('classic-blackjack.base_score', 100);
        $naturalScore = (int) config('classic-blackjack.natural_score', 150);
        $score = match ($result) {
            'natural' => $naturalScore,
            'win' => $baseScore * (int) $hand->score_multiplier,
            default => 0,
        };

        $hand->forceFill([
            'dealer_cards' => $dealerCards,
            'deck_index' => $deckIndex,
            'status' => 'settled',
            'result' => $result,
            'score_awarded' => $score,
            'settled_at' => now(),
            'state_version' => ((int) $hand->state_version) + 1,
        ])->save();

        $this->recordEvent($hand, 'hand.settled', $actorId, [
            'result' => $result,
            'score_awarded' => $score,
            'player_total' => HandValue::calculate($hand->player_cards)['total'],
            'dealer_total' => HandValue::calculate($dealerCards)['total'],
        ]);
    }

    private function recordEvent(BlackjackHand $hand, string $eventType, ?string $actorId, array $metadata = []): void
    {
        BlackjackEvent::query()->create([
            'hand_id' => $hand->getKey(),
            'event_type' => $eventType,
            'actor_id' => $actorId,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
