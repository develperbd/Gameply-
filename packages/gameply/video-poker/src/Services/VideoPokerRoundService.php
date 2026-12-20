<?php

declare(strict_types=1);

namespace Gameply\VideoPoker\Services;

use Gameply\VideoPoker\Domain\PokerDeck;
use Gameply\VideoPoker\Domain\PokerHandEvaluator;
use Gameply\VideoPoker\Domain\PokerScoreTable;
use Gameply\VideoPoker\Models\VideoPokerAction;
use Gameply\VideoPoker\Models\VideoPokerEvent;
use Gameply\VideoPoker\Models\VideoPokerRound;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class VideoPokerRoundService
{
    public function createRound(string $playerId): VideoPokerRound
    {
        return DB::transaction(function () use ($playerId): VideoPokerRound {
            DB::table('video_poker_player_locks')->insertOrIgnore([
                'player_id' => $playerId,
                'created_at' => now(),
            ]);

            DB::table('video_poker_player_locks')
                ->where('player_id', $playerId)
                ->lockForUpdate()
                ->first();

            $roundsThisHour = VideoPokerRound::query()
                ->where('player_id', $playerId)
                ->where('created_at', '>=', now()->subHour())
                ->count();

            if ($roundsThisHour >= (int) config('video-poker.max_rounds_per_hour', 30)) {
                throw ValidationException::withMessages(['round' => 'You have reached the practice round limit. Try again later.']);
            }

            $activeRound = VideoPokerRound::query()
                ->where('player_id', $playerId)
                ->where('status', 'hold_open')
                ->lockForUpdate()
                ->first();

            if ($activeRound !== null) {
                throw ValidationException::withMessages(['round' => 'Finish your current hand before starting another round.']);
            }

            $deck = PokerDeck::shuffled();
            $initialCards = array_slice($deck, 0, 5);
            $round = VideoPokerRound::query()->create([
                'uuid' => (string) Str::uuid(),
                'player_id' => $playerId,
                'status' => 'hold_open',
                'initial_cards' => $initialCards,
                'final_cards' => null,
                'held_positions' => [],
                'deck' => $deck,
                'deck_commitment' => PokerDeck::commitment($deck),
                'draw_index' => 5,
                'state_version' => 1,
            ]);

            $this->recordEvent($round, 'round.created', $playerId, [
                'deck_commitment' => $round->deck_commitment,
            ]);

            return $round->refresh();
        });
    }

    public function draw(
        VideoPokerRound $round,
        string $playerId,
        array $heldPositions,
        string $idempotencyKey,
        int $stateVersion,
    ): VideoPokerRound {
        return DB::transaction(function () use ($round, $playerId, $heldPositions, $idempotencyKey, $stateVersion): VideoPokerRound {
            $locked = VideoPokerRound::query()
                ->whereKey($round->getKey())
                ->where('player_id', $playerId)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = VideoPokerAction::query()
                ->where('round_id', $locked->getKey())
                ->where('player_id', $playerId)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            $normalizedHolds = array_values(array_unique(array_map('intval', $heldPositions)));
            sort($normalizedHolds);

            if ($existing !== null) {
                if ($existing->action !== 'hold:'.implode(',', $normalizedHolds) || (int) $existing->state_version !== $stateVersion) {
                    throw ValidationException::withMessages(['held_positions' => 'This idempotency key was already used for a different hold selection.']);
                }

                return $locked->refresh();
            }

            if ($locked->status !== 'hold_open') {
                throw ValidationException::withMessages(['round' => 'This hand is no longer accepting hold selections.']);
            }

            if ((int) $locked->state_version !== $stateVersion) {
                throw ValidationException::withMessages(['state_version' => 'The hand changed. Refresh and try again.']);
            }

            if (count($normalizedHolds) !== count($heldPositions)
                || count(array_filter($normalizedHolds, static fn (int $position): bool => $position >= 0 && $position <= 4)) !== count($normalizedHolds)) {
                throw ValidationException::withMessages(['held_positions' => 'Choose unique card positions from 0 through 4.']);
            }

            VideoPokerAction::query()->create([
                'round_id' => $locked->getKey(),
                'player_id' => $playerId,
                'action' => 'hold:'.implode(',', $normalizedHolds),
                'idempotency_key' => $idempotencyKey,
                'state_version' => $stateVersion,
                'created_at' => now(),
            ]);

            $deck = $locked->deck;
            $drawIndex = (int) $locked->draw_index;
            $finalCards = $locked->initial_cards;

            foreach (range(0, 4) as $position) {
                if (in_array($position, $normalizedHolds, true)) {
                    continue;
                }

                $finalCards[$position] = PokerDeck::draw($deck, $drawIndex++);
            }

            $evaluation = PokerHandEvaluator::evaluate($finalCards);
            $score = PokerScoreTable::score($evaluation['category']);

            $locked->forceFill([
                'status' => 'settled',
                'held_positions' => $normalizedHolds,
                'final_cards' => $finalCards,
                'draw_index' => $drawIndex,
                'hand_category' => $evaluation['category'],
                'score_awarded' => $score,
                'settled_at' => now(),
                'state_version' => $stateVersion + 1,
            ])->save();

            $this->recordEvent($locked, 'round.settled', $playerId, [
                'hand_category' => $evaluation['category'],
                'score_awarded' => $score,
                'held_count' => count($normalizedHolds),
            ]);

            return $locked->refresh();
        });
    }

    private function recordEvent(VideoPokerRound $round, string $eventType, ?string $actorId, array $metadata = []): void
    {
        VideoPokerEvent::query()->create([
            'round_id' => $round->getKey(),
            'event_type' => $eventType,
            'actor_id' => $actorId,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
