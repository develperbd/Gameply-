<?php

declare(strict_types=1);

namespace Gameply\RummyArena\Services;

use Gameply\RummyArena\Domain\RummyBotStrategy;
use Gameply\RummyArena\Domain\RummyDeck;
use Gameply\RummyArena\Domain\RummyGroupValidator;
use Gameply\RummyArena\Models\RummyArenaEvent;
use Gameply\RummyArena\Models\RummyArenaMove;
use Gameply\RummyArena\Models\RummyArenaRound;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class RummyRoundService
{
    public function createRound(string $playerId): RummyArenaRound
    {
        return DB::transaction(function () use ($playerId): RummyArenaRound {
            DB::table('rummy_arena_player_locks')->insertOrIgnore([
                'player_id' => $playerId,
                'created_at' => now(),
            ]);

            DB::table('rummy_arena_player_locks')
                ->where('player_id', $playerId)
                ->lockForUpdate()
                ->first();

            $roundsThisHour = RummyArenaRound::query()
                ->where('player_id', $playerId)
                ->where('created_at', '>=', now()->subHour())
                ->count();

            if ($roundsThisHour >= (int) config('rummy-arena.max_rounds_per_hour', 10)) {
                throw ValidationException::withMessages(['round' => 'You have reached the practice round limit. Try again later.']);
            }

            $active = RummyArenaRound::query()
                ->where('player_id', $playerId)
                ->whereIn('status', ['player_draw', 'player_discard'])
                ->lockForUpdate()
                ->first();

            if ($active !== null) {
                throw ValidationException::withMessages(['round' => 'Complete your current Rummy round before starting another.']);
            }

            $deck = RummyDeck::shuffled();
            $playerHand = array_slice($deck, 0, 13);
            $opponentHand = array_slice($deck, 13, 13);
            $remaining = array_slice($deck, 26);
            $indicatorIndex = null;

            foreach ($remaining as $index => $card) {
                if ($card['kind'] === 'card') {
                    $indicatorIndex = $index;
                    break;
                }
            }

            if ($indicatorIndex === null) {
                throw new \RuntimeException('The Rummy shoe did not contain a wild-rank indicator card.');
            }

            $indicator = $remaining[$indicatorIndex];
            array_splice($remaining, $indicatorIndex, 1);
            $initialDiscard = array_shift($remaining);
            $stock = array_values($remaining);
            $uuid = (string) Str::uuid();
            $nonce = bin2hex(random_bytes(32));
            $botSeed = bin2hex(random_bytes(32));

            $round = RummyArenaRound::query()->create([
                'uuid' => $uuid,
                'player_id' => $playerId,
                'status' => 'player_draw',
                'player_hand' => $playerHand,
                'opponent_hand' => $opponentHand,
                'deck' => $deck,
                'stock' => $stock,
                'discard_pile' => [$initialDiscard],
                'wild_indicator' => $indicator,
                'initial_discard_id' => $initialDiscard['id'],
                'wild_rank' => $indicator['rank'],
                'nonce' => $nonce,
                'bot_seed' => $botSeed,
                'commitment' => RummyDeck::commitment($uuid, $nonce, $deck, $indicator, $initialDiscard),
                'turn_count' => 0,
                'state_version' => 1,
            ]);

            $this->recordEvent($round, 'round.created', $playerId, [
                'commitment' => $round->commitment,
                'wild_rank' => $round->wild_rank,
            ]);

            return $round->refresh();
        });
    }

    public function draw(
        RummyArenaRound $round,
        string $playerId,
        string $source,
        string $idempotencyKey,
        int $stateVersion,
    ): RummyArenaRound {
        if (in_array($source, ['stock', 'discard'], true) === false) {
            throw ValidationException::withMessages(['source' => 'Choose the closed stock or open discard pile.']);
        }

        return DB::transaction(function () use ($round, $playerId, $source, $idempotencyKey, $stateVersion): RummyArenaRound {
            $locked = $this->lockOwnedRound($round, $playerId);
            $payloadHash = hash('sha256', implode('|', ['draw', $source, $stateVersion]));
            $existing = $this->existingMove($locked, $playerId, $idempotencyKey, $payloadHash);

            if ($existing !== null) {
                return $locked->refresh();
            }

            $this->assertState($locked, 'player_draw', $stateVersion);

            $stock = $locked->stock;
            $discard = $locked->discard_pile;

            if ($stock === []) {
                [$stock, $discard] = $this->rebuildStock($stock, $discard);

                if ($stock === []) {
                    return $this->resolve($locked, 'draw', 20, 'round.stock_exhausted');
                }
            }

            if ($source === 'discard') {
                if ($discard === []) {
                    throw ValidationException::withMessages(['source' => 'There is no card in the open discard pile.']);
                }

                $card = array_pop($discard);
            } else {
                if ($stock === []) {
                    throw ValidationException::withMessages(['source' => 'The closed stock is empty.']);
                }

                $card = array_pop($stock);
            }

            $hand = $locked->player_hand;
            $hand[] = $card;

            $locked->forceFill([
                'player_hand' => $hand,
                'stock' => $stock,
                'discard_pile' => $discard,
                'draw_source' => $source,
                'drawn_card_id' => $card['id'],
                'status' => 'player_discard',
                'state_version' => $stateVersion + 1,
            ])->save();

            $this->recordMove($locked, $playerId, 'draw', $card['id'], $source, $idempotencyKey, $payloadHash, $stateVersion, []);
            $this->recordEvent($locked, 'player.drew', $playerId, ['source' => $source]);

            return $locked->refresh();
        });
    }

    public function discard(
        RummyArenaRound $round,
        string $playerId,
        string $cardId,
        bool $declare,
        string $idempotencyKey,
        int $stateVersion,
    ): RummyArenaRound {
        return DB::transaction(function () use ($round, $playerId, $cardId, $declare, $idempotencyKey, $stateVersion): RummyArenaRound {
            $locked = $this->lockOwnedRound($round, $playerId);
            $payloadHash = hash('sha256', implode('|', ['discard', $cardId, (int) $declare, $stateVersion]));
            $existing = $this->existingMove($locked, $playerId, $idempotencyKey, $payloadHash);

            if ($existing !== null) {
                return $locked->refresh();
            }

            $this->assertState($locked, 'player_discard', $stateVersion);
            $hand = $locked->player_hand;

            if (count($hand) !== 14) {
                throw ValidationException::withMessages(['hand' => 'Draw exactly one card before discarding.']);
            }

            $index = null;
            foreach ($hand as $position => $card) {
                if ($card['id'] === $cardId) {
                    $index = $position;
                    break;
                }
            }

            if ($index === null) {
                throw ValidationException::withMessages(['card_id' => 'That card is not in your hand.']);
            }

            if ($locked->draw_source === 'discard' && $locked->drawn_card_id === $cardId) {
                throw ValidationException::withMessages(['card_id' => 'You cannot immediately discard the card picked from the open discard pile.']);
            }

            $discarded = $hand[$index];
            array_splice($hand, $index, 1);
            $discardPile = $locked->discard_pile;
            $discardPile[] = $discarded;

            $locked->forceFill([
                'player_hand' => array_values($hand),
                'discard_pile' => $discardPile,
                'draw_source' => null,
                'drawn_card_id' => null,
                'state_version' => $stateVersion + 1,
            ])->save();

            $this->recordMove($locked, $playerId, 'discard', $cardId, null, $idempotencyKey, $payloadHash, $stateVersion, [
                'declare' => $declare,
            ]);
            $this->recordEvent($locked, 'player.discarded', $playerId, ['card_id' => $cardId]);

            if ($declare) {
                $analysis = RummyGroupValidator::analyze($hand, $locked->wild_rank);

                if ($analysis['valid'] === false) {
                    throw ValidationException::withMessages(['declaration' => 'Your hand does not contain two sequences including at least one pure sequence.']);
                }

                return $this->resolve($locked, 'player', 100, 'round.player_declared', [
                    'player_groups' => $analysis['groups'],
                ]);
            }

            return $this->runOpponentTurn($locked);
        });
    }

    private function runOpponentTurn(RummyArenaRound $round): RummyArenaRound
    {
        $stock = $round->stock;
        $discard = $round->discard_pile;

        if ($stock === []) {
            [$stock, $discard] = $this->rebuildStock($stock, $discard);

            if ($stock === []) {
                return $this->resolve($round, 'draw', 20, 'round.stock_exhausted');
            }
        }

        $opponentHand = $round->opponent_hand;
        $stockTop = $stock === [] ? null : $stock[array_key_last($stock)];
        $discardTop = $discard === [] ? null : $discard[array_key_last($discard)];
        $source = RummyBotStrategy::chooseDrawSource($opponentHand, $stockTop, $discardTop, $round->wild_rank, $round->bot_seed);

        if ($source === 'discard' && $discard !== []) {
            $drawn = array_pop($discard);
        } elseif ($stock !== []) {
            $source = 'stock';
            $drawn = array_pop($stock);
        } else {
            return $this->resolve($round, 'draw', 20, 'round.stock_exhausted');
        }

        $opponentHand[] = $drawn;
        $discardCard = RummyBotStrategy::chooseDiscard($opponentHand, $round->wild_rank, $round->bot_seed, $source === 'discard' ? $drawn['id'] : null);
        $opponentHand = array_values(array_filter(
            $opponentHand,
            static fn (array $card): bool => $card['id'] !== $discardCard['id'],
        ));
        $discard[] = $discardCard;
        $nextTurn = (int) $round->turn_count + 1;

        $this->recordMove($round, 'bot', 'draw', $drawn['id'], $source, 'bot-turn-'.$nextTurn.'-draw', hash('sha256', 'bot-draw|'.$nextTurn.'|'.$source), (int) $round->state_version, []);
        $this->recordMove($round, 'bot', 'discard', $discardCard['id'], null, 'bot-turn-'.$nextTurn.'-discard', hash('sha256', 'bot-discard|'.$nextTurn.'|'.$discardCard['id']), (int) $round->state_version, []);

        $round->forceFill([
            'opponent_hand' => $opponentHand,
            'stock' => $stock,
            'discard_pile' => $discard,
            'turn_count' => $nextTurn,
            'status' => 'player_draw',
            'state_version' => (int) $round->state_version + 1,
        ])->save();

        $this->recordEvent($round, 'opponent.completed_turn', 'bot', ['turn_count' => $nextTurn]);

        $analysis = RummyGroupValidator::analyze($opponentHand, $round->wild_rank);

        if ($analysis['valid']) {
            return $this->resolve($round, 'opponent', 0, 'round.opponent_declared', [
                'opponent_groups' => $analysis['groups'],
            ]);
        }

        if ($nextTurn >= (int) config('rummy-arena.max_turns', 60)) {
            return $this->resolve($round, 'draw', 20, 'round.turn_limit_reached');
        }

        return $round->refresh();
    }

    private function rebuildStock(array $stock, array $discard): array
    {
        if ($stock !== [] || count($discard) <= 1) {
            return [$stock, $discard];
        }

        $top = array_pop($discard);
        $stock = RummyDeck::shuffle($discard);

        return [$stock, [$top]];
    }

    private function lockOwnedRound(RummyArenaRound $round, string $playerId): RummyArenaRound
    {
        return RummyArenaRound::query()
            ->whereKey($round->getKey())
            ->where('player_id', $playerId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function assertState(RummyArenaRound $round, string $expected, int $stateVersion): void
    {
        if ($round->status !== $expected) {
            throw ValidationException::withMessages(['round' => 'The round is not ready for this action.']);
        }

        if ((int) $round->state_version !== $stateVersion) {
            throw ValidationException::withMessages(['state_version' => 'The round changed. Refresh and try again.']);
        }
    }

    private function existingMove(RummyArenaRound $round, string $actorId, string $key, string $payloadHash): ?RummyArenaMove
    {
        $existing = RummyArenaMove::query()
            ->where('round_id', $round->getKey())
            ->where('actor_id', $actorId)
            ->where('idempotency_key', $key)
            ->first();

        if ($existing !== null && ! hash_equals($existing->payload_hash, $payloadHash)) {
            throw ValidationException::withMessages(['idempotency_key' => 'This idempotency key was already used for a different move.']);
        }

        return $existing;
    }

    private function recordMove(
        RummyArenaRound $round,
        string $actorId,
        string $type,
        ?string $cardId,
        ?string $source,
        string $key,
        string $payloadHash,
        int $stateVersion,
        array $metadata,
    ): void {
        RummyArenaMove::query()->create([
            'round_id' => $round->getKey(),
            'actor_id' => $actorId,
            'move_type' => $type,
            'card_id' => $cardId,
            'source' => $source,
            'idempotency_key' => $key,
            'payload_hash' => $payloadHash,
            'state_version' => $stateVersion,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }

    private function resolve(
        RummyArenaRound $round,
        string $winner,
        int $score,
        string $eventType,
        array $metadata = [],
    ): RummyArenaRound {
        $round->forceFill([
            'status' => 'resolved',
            'winner' => $winner,
            'score_awarded' => $score,
            'resolved_at' => now(),
            'state_version' => (int) $round->state_version + 1,
        ])->save();

        $this->recordEvent($round, $eventType, $winner === 'player' ? (string) $round->player_id : $winner, $metadata);

        return $round->refresh();
    }

    private function recordEvent(RummyArenaRound $round, string $eventType, ?string $actorId, array $metadata = []): void
    {
        RummyArenaEvent::query()->create([
            'round_id' => $round->getKey(),
            'event_type' => $eventType,
            'actor_id' => $actorId,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
