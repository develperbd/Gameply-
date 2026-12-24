<?php

declare(strict_types=1);

namespace Gameply\SolitaireClassic\Services;

use Gameply\SolitaireClassic\Domain\SolitaireDeck;
use Gameply\SolitaireClassic\Domain\SolitaireRules;
use Gameply\SolitaireClassic\Domain\SolitaireStateValidator;
use Gameply\SolitaireClassic\Models\SolitaireGame;
use Gameply\SolitaireClassic\Models\SolitaireMove;
use Gameply\SolitaireClassic\Models\SolitaireSnapshot;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class SolitaireGameService
{
    public function createGame(string $playerId, string $drawMode): SolitaireGame
    {
        if (! in_array($drawMode, ['draw-one', 'draw-three'], true)) {
            throw ValidationException::withMessages(['draw_mode' => 'Choose Draw 1 or Draw 3.']);
        }

        return DB::transaction(function () use ($playerId, $drawMode): SolitaireGame {
            DB::table('solitaire_classic_player_locks')->insertOrIgnore([
                'player_id' => $playerId,
                'created_at' => now(),
            ]);
            DB::table('solitaire_classic_player_locks')
                ->where('player_id', $playerId)
                ->lockForUpdate()
                ->first();

            $created = SolitaireGame::query()
                ->where('player_id', $playerId)
                ->where('created_at', '>=', now()->subHour())
                ->count();

            if ($created >= (int) config('solitaire-classic.max_games_per_hour', 20)) {
                throw ValidationException::withMessages(['game' => 'You have reached the new-game limit. Try again later.']);
            }

            $active = SolitaireGame::query()
                ->where('player_id', $playerId)
                ->where('status', 'active')
                ->lockForUpdate()
                ->exists();

            if ($active) {
                throw ValidationException::withMessages(['game' => 'Abandon or finish your active game before starting another.']);
            }

            $deck = SolitaireDeck::shuffled();
            $uuid = (string) Str::uuid();
            $nonce = bin2hex(random_bytes(32));
            $state = SolitaireRules::newState($deck, $drawMode);
            SolitaireStateValidator::assertState($state);

            $game = SolitaireGame::query()->create([
                'uuid' => $uuid,
                'player_id' => $playerId,
                'status' => 'active',
                'draw_mode' => $drawMode,
                'allow_foundation_return' => (bool) config('solitaire-classic.allow_foundation_return', false),
                'deck' => $deck,
                'state' => $state,
                'initial_state' => $state,
                'commitment' => SolitaireDeck::commitment($uuid, $nonce, $deck),
                'nonce' => $nonce,
                'state_version' => 1,
                'snapshot_sequence' => 1,
                'moves_count' => 0,
                'elapsed_seconds' => 0,
                'started_at' => now(),
            ]);

            SolitaireSnapshot::query()->create([
                'game_id' => $game->getKey(),
                'sequence' => 1,
                'state' => $state,
                'moves_count' => 0,
                'created_at' => now(),
            ]);

            DB::table('solitaire_classic_statistics')->insertOrIgnore([
                'player_id' => $playerId,
                'draw_mode' => $drawMode,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('solitaire_classic_statistics')
                ->where('player_id', $playerId)
                ->where('draw_mode', $drawMode)
                ->increment('games_started');

            return $game->refresh();
        });
    }

    public function act(
        SolitaireGame $game,
        string $playerId,
        string $action,
        array $input,
        string $idempotencyKey,
        int $stateVersion,
    ): SolitaireGame {
        return DB::transaction(function () use ($game, $playerId, $action, $input, $idempotencyKey, $stateVersion): SolitaireGame {
            $locked = $this->lockOwnedGame($game, $playerId);
            $payloadHash = hash('sha256', json_encode([$action, $input, $stateVersion], JSON_THROW_ON_ERROR));
            $existing = $this->existingMove($locked, $idempotencyKey, $payloadHash);

            if ($existing !== null) {
                return $this->resultForExistingMove($locked, $existing);
            }

            $this->assertActiveVersion($locked, $stateVersion);
            $this->assertHistoryCapacity($locked);
            $before = $locked->state;
            SolitaireStateValidator::assertState($before);

            if ($action === 'draw') {
                if ($before['stock'] === []) {
                    $after = SolitaireRules::draw($before);
                    $action = 'recycle';
                    $source = 'waste';
                    $destination = 'stock';
                    $cardIds = array_column($before['waste'], 'id');
                } else {
                    $after = SolitaireRules::draw($before);
                    $source = 'stock';
                    $destination = 'waste';
                    $newWaste = array_slice($after['waste'], count($before['waste']));
                    $cardIds = array_column($newWaste, 'id');
                }
            } elseif ($action === 'move') {
                $source = $input['source'] ?? '';
                $destination = $input['destination'] ?? '';
                $cardId = $input['card_id'] ?? null;
                if (! is_string($source) || ! is_string($destination) || ! is_string($cardId)) {
                    throw ValidationException::withMessages(['move' => 'A source, destination and card ID are required.']);
                }
                try {
                    $after = SolitaireRules::move($before, $source, $destination, $cardId, (bool) $locked->allow_foundation_return);
                } catch (InvalidArgumentException $exception) {
                    throw ValidationException::withMessages(['move' => $exception->getMessage()]);
                }
                $cardIds = $this->cardsAddedToDestination($before, $after, $destination);
            } else {
                throw ValidationException::withMessages(['action' => 'Unsupported Solitaire action.']);
            }

            SolitaireStateValidator::assertState($after);
            $this->persistTransition($locked, $before, $after, $action, $source, $destination, $cardIds, $idempotencyKey, $payloadHash);

            return $locked->refresh();
        });
    }

    public function undo(SolitaireGame $game, string $playerId, string $idempotencyKey, int $stateVersion): SolitaireGame
    {
        return DB::transaction(function () use ($game, $playerId, $idempotencyKey, $stateVersion): SolitaireGame {
            $locked = $this->lockOwnedGame($game, $playerId);
            $payloadHash = hash('sha256', 'undo|'.$stateVersion);
            $existing = $this->existingMove($locked, $idempotencyKey, $payloadHash);

            if ($existing !== null) {
                return $this->resultForExistingMove($locked, $existing);
            }

            $this->assertActiveVersion($locked, $stateVersion);
            $this->assertHistoryCapacity($locked);
            $currentSequence = (int) $locked->snapshot_sequence;
            $previous = SolitaireSnapshot::query()
                ->where('game_id', $locked->getKey())
                ->where('sequence', '<', $currentSequence)
                ->orderByDesc('sequence')
                ->first();

            if ($previous === null) {
                throw ValidationException::withMessages(['undo' => 'There is no move to undo.']);
            }

            $before = $locked->state;
            $after = $previous->state;
            SolitaireStateValidator::assertState($after);

            SolitaireSnapshot::query()
                ->where('game_id', $locked->getKey())
                ->where('sequence', '>=', $previous->sequence)
                ->delete();

            $nextSequence = $currentSequence + 1;
            $locked->forceFill([
                'state' => $after,
                'moves_count' => (int) $previous->moves_count,
                'state_version' => $stateVersion + 1,
                'snapshot_sequence' => $nextSequence,
                'status' => 'active',
                'resolved_at' => null,
            ])->save();

            SolitaireSnapshot::query()->create([
                'game_id' => $locked->getKey(),
                'sequence' => $nextSequence,
                'state' => $after,
                'moves_count' => (int) $previous->moves_count,
                'created_at' => now(),
            ]);

            $this->recordMove($locked, 'undo', null, null, [], $idempotencyKey, $payloadHash, $stateVersion, $before, $after, [
                'restored_snapshot' => (int) $previous->sequence,
            ]);

            return $locked->refresh();
        });
    }

    public function restart(SolitaireGame $game, string $playerId, int $stateVersion): SolitaireGame
    {
        return DB::transaction(function () use ($game, $playerId, $stateVersion): SolitaireGame {
            DB::table('solitaire_classic_player_locks')->insertOrIgnore([
                'player_id' => $playerId,
                'created_at' => now(),
            ]);
            DB::table('solitaire_classic_player_locks')
                ->where('player_id', $playerId)
                ->lockForUpdate()
                ->first();

            $source = $this->lockOwnedGame($game, $playerId);
            if ((int) $source->state_version !== $stateVersion) {
                throw ValidationException::withMessages(['state_version' => 'The game changed. Refresh before restarting.']);
            }

            $otherActive = SolitaireGame::query()
                ->where('player_id', $playerId)
                ->where('status', 'active')
                ->where('id', '<>', $source->getKey())
                ->lockForUpdate()
                ->exists();

            if ($otherActive) {
                throw ValidationException::withMessages(['game' => 'Another active game already exists for this player.']);
            }

            if ($source->status === 'active') {
                $elapsed = max(0, now()->diffInSeconds($source->started_at, true));
                $source->forceFill([
                    'status' => 'abandoned',
                    'resolved_at' => now(),
                    'elapsed_seconds' => $elapsed,
                    'state_version' => $stateVersion + 1,
                ])->save();

                DB::table('solitaire_classic_statistics')
                    ->where('player_id', $playerId)
                    ->where('draw_mode', $source->draw_mode)
                    ->update([
                        'games_abandoned' => DB::raw('games_abandoned + 1'),
                        'total_moves' => DB::raw('total_moves + '.(int) $source->moves_count),
                        'total_seconds' => DB::raw('total_seconds + '.$elapsed),
                        'updated_at' => now(),
                    ]);
            }

            $created = SolitaireGame::query()
                ->where('player_id', $playerId)
                ->where('created_at', '>=', now()->subHour())
                ->count();
            if ($created >= (int) config('solitaire-classic.max_games_per_hour', 20)) {
                throw ValidationException::withMessages(['game' => 'You have reached the new-game limit. Try again later.']);
            }

            $deck = $source->deck;
            $drawMode = $source->draw_mode;
            $uuid = (string) Str::uuid();
            $nonce = bin2hex(random_bytes(32));
            $state = SolitaireRules::newState($deck, $drawMode);

            $restarted = SolitaireGame::query()->create([
                'uuid' => $uuid,
                'player_id' => $playerId,
                'status' => 'active',
                'draw_mode' => $drawMode,
                'allow_foundation_return' => (bool) $source->allow_foundation_return,
                'deck' => $deck,
                'state' => $state,
                'initial_state' => $state,
                'commitment' => SolitaireDeck::commitment($uuid, $nonce, $deck),
                'nonce' => $nonce,
                'state_version' => 1,
                'snapshot_sequence' => 1,
                'moves_count' => 0,
                'elapsed_seconds' => 0,
                'started_at' => now(),
            ]);

            SolitaireSnapshot::query()->create([
                'game_id' => $restarted->getKey(),
                'sequence' => 1,
                'state' => $state,
                'moves_count' => 0,
                'created_at' => now(),
            ]);

            DB::table('solitaire_classic_statistics')->insertOrIgnore([
                'player_id' => $playerId,
                'draw_mode' => $drawMode,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('solitaire_classic_statistics')
                ->where('player_id', $playerId)
                ->where('draw_mode', $drawMode)
                ->increment('games_started');

            return $restarted->refresh();
        });
    }

    public function abandon(SolitaireGame $game, string $playerId, int $stateVersion): SolitaireGame
    {
        return DB::transaction(function () use ($game, $playerId, $stateVersion): SolitaireGame {
            $locked = $this->lockOwnedGame($game, $playerId);
            $this->assertActiveVersion($locked, $stateVersion);
            $locked->forceFill([
                'status' => 'abandoned',
                'resolved_at' => now(),
                'elapsed_seconds' => max(0, now()->diffInSeconds($locked->started_at, true)),
                'state_version' => $stateVersion + 1,
            ])->save();

            DB::table('solitaire_classic_statistics')
                ->where('player_id', $playerId)
                ->where('draw_mode', $locked->draw_mode)
                ->update([
                    'games_abandoned' => DB::raw('games_abandoned + 1'),
                    'total_moves' => DB::raw('total_moves + '.(int) $locked->moves_count),
                    'total_seconds' => DB::raw('total_seconds + '.(int) $locked->elapsed_seconds),
                    'updated_at' => now(),
                ]);

            return $locked->refresh();
        });
    }

    public function hint(SolitaireGame $game, string $playerId): ?array
    {
        $owned = SolitaireGame::query()
            ->whereKey($game->getKey())
            ->where('player_id', $playerId)
            ->firstOrFail();

        if ($owned->status !== 'active') {
            return null;
        }

        return SolitaireRules::hint($owned->state, (bool) $owned->allow_foundation_return);
    }

    private function cardsAddedToDestination(array $before, array $after, string $destination): array
    {
        [$type, $index] = explode(':', $destination, 2);
        $beforePile = $type === 'foundation'
            ? ($before['foundations'][$index] ?? [])
            : ($before['tableau'][(int) $index] ?? []);
        $afterPile = $type === 'foundation'
            ? ($after['foundations'][$index] ?? [])
            : ($after['tableau'][(int) $index] ?? []);

        return array_column(array_slice($afterPile, count($beforePile)), 'id');
    }

    private function persistTransition(
        SolitaireGame $game,
        array $before,
        array $after,
        string $action,
        ?string $source,
        ?string $destination,
        array $cardIds,
        string $idempotencyKey,
        string $payloadHash,
    ): void {
        $nextSequence = (int) $game->snapshot_sequence + 1;
        $movesCount = (int) $game->moves_count + 1;
        $status = SolitaireRules::isWon($after) ? 'won' : 'active';
        $game->forceFill([
            'state' => $after,
            'moves_count' => $movesCount,
            'state_version' => (int) $game->state_version + 1,
            'snapshot_sequence' => $nextSequence,
            'status' => $status,
            'resolved_at' => $status === 'won' ? now() : null,
            'elapsed_seconds' => max(0, now()->diffInSeconds($game->started_at, true)),
        ])->save();

        SolitaireSnapshot::query()->create([
            'game_id' => $game->getKey(),
            'sequence' => $nextSequence,
            'state' => $after,
            'moves_count' => $movesCount,
            'created_at' => now(),
        ]);

        $this->recordMove($game, $action, $source, $destination, $cardIds, $idempotencyKey, $payloadHash, (int) $game->state_version - 1, $before, $after);

        if ($status === 'won') {
            DB::table('solitaire_classic_statistics')
                ->where('player_id', $game->player_id)
                ->where('draw_mode', $game->draw_mode)
                ->update([
                    'games_won' => DB::raw('games_won + 1'),
                    'total_moves' => DB::raw('total_moves + '.$movesCount),
                    'total_seconds' => DB::raw('total_seconds + '.(int) $game->elapsed_seconds),
                    'best_seconds' => DB::raw('CASE WHEN best_seconds IS NULL OR best_seconds > '.(int) $game->elapsed_seconds.' THEN '.(int) $game->elapsed_seconds.' ELSE best_seconds END'),
                    'updated_at' => now(),
                ]);
        }
    }

    private function recordMove(
        SolitaireGame $game,
        string $action,
        ?string $source,
        ?string $destination,
        array $cardIds,
        string $idempotencyKey,
        string $payloadHash,
        int $stateVersion,
        array $before,
        array $after,
        array $metadata = [],
    ): void {
        SolitaireMove::query()->create([
            'game_id' => $game->getKey(),
            'sequence' => (int) $game->snapshot_sequence,
            'action_type' => $action,
            'source' => $source,
            'destination' => $destination,
            'card_ids' => $cardIds,
            'idempotency_key' => $idempotencyKey,
            'state_version' => $stateVersion,
            'before_hash' => hash('sha256', json_encode($before, JSON_THROW_ON_ERROR)),
            'after_hash' => hash('sha256', json_encode($after, JSON_THROW_ON_ERROR)),
            'before_state' => $before,
            'after_state' => $after,
            'metadata' => $metadata + [
                'payload_hash' => $payloadHash,
                'moves_count' => (int) $game->moves_count,
                'status' => (string) $game->status,
                'elapsed_seconds' => (int) $game->elapsed_seconds,
            ],
            'created_at' => now(),
        ]);
    }

    private function resultForExistingMove(SolitaireGame $current, SolitaireMove $move): SolitaireGame
    {
        $result = clone $current;
        $result->setAttribute('state', $move->after_state);
        $result->setAttribute('state_version', (int) $move->state_version + 1);
        $result->setAttribute('snapshot_sequence', (int) $move->sequence);
        $result->setAttribute('moves_count', (int) ($move->metadata['moves_count'] ?? $move->after_state['moves'] ?? 0));
        $result->setAttribute('status', (string) ($move->metadata['status'] ?? $move->after_state['status'] ?? 'active'));
        $result->setAttribute('elapsed_seconds', (int) ($move->metadata['elapsed_seconds'] ?? $current->elapsed_seconds));

        return $result;
    }

    private function existingMove(SolitaireGame $game, string $key, string $payloadHash): ?SolitaireMove
    {
        $existing = SolitaireMove::query()
            ->where('game_id', $game->getKey())
            ->where('idempotency_key', $key)
            ->first();

        if ($existing !== null && ! hash_equals((string) ($existing->metadata['payload_hash'] ?? ''), $payloadHash)) {
            throw ValidationException::withMessages(['idempotency_key' => 'This key was already used for a different action.']);
        }

        return $existing;
    }

    private function assertHistoryCapacity(SolitaireGame $game): void
    {
        $maximum = (int) config('solitaire-classic.max_history', 500);
        $count = SolitaireMove::query()->where('game_id', $game->getKey())->count();

        if ($count >= $maximum) {
            throw ValidationException::withMessages(['history' => 'This game reached its move-history limit. Restart the deal to continue.']);
        }
    }

    private function assertActiveVersion(SolitaireGame $game, int $stateVersion): void
    {
        if ($game->status !== 'active') {
            throw ValidationException::withMessages(['game' => 'This game is no longer active.']);
        }

        if ((int) $game->state_version !== $stateVersion) {
            throw ValidationException::withMessages(['state_version' => 'The game changed. Refresh before trying again.']);
        }
    }

    private function lockOwnedGame(SolitaireGame $game, string $playerId): SolitaireGame
    {
        return SolitaireGame::query()
            ->whereKey($game->getKey())
            ->where('player_id', $playerId)
            ->lockForUpdate()
            ->firstOrFail();
    }
}
