<?php

declare(strict_types=1);

namespace Gameply\KenoStars\Services;

use Gameply\KenoStars\Domain\KenoProbability;
use Gameply\KenoStars\Domain\KenoResult;
use Gameply\KenoStars\Domain\KenoScorer;
use Gameply\KenoStars\Domain\KenoSelection;
use Gameply\KenoStars\Domain\NumberPool;
use Gameply\KenoStars\Models\KenoStarsAction;
use Gameply\KenoStars\Models\KenoStarsEvent;
use Gameply\KenoStars\Models\KenoStarsRound;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class KenoRoundService
{
    public function createRound(string $playerId): KenoStarsRound
    {
        return DB::transaction(function () use ($playerId): KenoStarsRound {
            DB::table('keno_stars_player_locks')->insertOrIgnore([
                'player_id' => $playerId,
                'created_at' => now(),
            ]);

            DB::table('keno_stars_player_locks')
                ->where('player_id', $playerId)
                ->lockForUpdate()
                ->first();

            $roundsThisHour = KenoStarsRound::query()
                ->where('player_id', $playerId)
                ->where('created_at', '>=', now()->subHour())
                ->count();

            if ($roundsThisHour >= (int) config('keno-stars.max_rounds_per_hour', 30)) {
                throw ValidationException::withMessages(['round' => 'You have reached the practice round limit. Try again later.']);
            }

            $activeRound = KenoStarsRound::query()
                ->where('player_id', $playerId)
                ->where('status', 'selection_open')
                ->lockForUpdate()
                ->first();

            if ($activeRound !== null) {
                throw ValidationException::withMessages(['round' => 'Complete your current five-number selection before starting another round.']);
            }

            $draw = array_slice(NumberPool::shuffled(), 0, 20);
            sort($draw);
            $uuid = (string) Str::uuid();
            $nonce = bin2hex(random_bytes(32));
            $round = KenoStarsRound::query()->create([
                'uuid' => $uuid,
                'player_id' => $playerId,
                'status' => 'selection_open',
                'draw' => $draw,
                'nonce' => $nonce,
                'commitment' => NumberPool::commitment($uuid, $nonce, $draw),
                'state_version' => 1,
            ]);

            $this->recordEvent($round, 'round.created', $playerId, [
                'commitment' => $round->commitment,
            ]);

            return $round->refresh();
        });
    }

    public function submitSelection(
        KenoStarsRound $round,
        string $playerId,
        array $picks,
        string $idempotencyKey,
        int $stateVersion,
    ): KenoStarsRound {
        try {
            $canonicalPicks = KenoSelection::canonicalize($picks);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['player_picks' => $exception->getMessage()]);
        }

        return DB::transaction(function () use ($round, $playerId, $canonicalPicks, $idempotencyKey, $stateVersion): KenoStarsRound {
            $locked = KenoStarsRound::query()
                ->whereKey($round->getKey())
                ->where('player_id', $playerId)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = KenoStarsAction::query()
                ->where('round_id', $locked->getKey())
                ->where('player_id', $playerId)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                if ($existing->player_picks !== $canonicalPicks || (int) $existing->state_version !== $stateVersion) {
                    throw ValidationException::withMessages(['player_picks' => 'This idempotency key was already used for a different selection.']);
                }

                return $locked->refresh();
            }

            if ($locked->status !== 'selection_open') {
                throw ValidationException::withMessages(['round' => 'This round has already been resolved.']);
            }

            if ((int) $locked->state_version !== $stateVersion) {
                throw ValidationException::withMessages(['state_version' => 'The round changed. Refresh and try again.']);
            }

            KenoStarsAction::query()->create([
                'round_id' => $locked->getKey(),
                'player_id' => $playerId,
                'player_picks' => $canonicalPicks,
                'idempotency_key' => $idempotencyKey,
                'state_version' => $stateVersion,
                'created_at' => now(),
            ]);

            $matches = KenoResult::matches($canonicalPicks, $locked->draw);
            $matchCount = count($matches);
            $score = KenoScorer::score($matchCount);
            $locked->forceFill([
                'status' => 'resolved',
                'player_picks' => $canonicalPicks,
                'match_numbers' => $matches,
                'match_count' => $matchCount,
                'score_awarded' => $score,
                'resolved_at' => now(),
                'state_version' => $stateVersion + 1,
            ])->save();

            $this->recordEvent($locked, 'round.resolved', $playerId, [
                'match_count' => $matchCount,
                'score_awarded' => $score,
            ]);

            return $locked->refresh();
        });
    }

    private function recordEvent(KenoStarsRound $round, string $eventType, ?string $actorId, array $metadata = []): void
    {
        KenoStarsEvent::query()->create([
            'round_id' => $round->getKey(),
            'event_type' => $eventType,
            'actor_id' => $actorId,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
