<?php

declare(strict_types=1);

namespace Gameply\LuckyWheel\Services;

use Gameply\LuckyWheel\Contracts\RandomIntegerGenerator;
use Gameply\LuckyWheel\Domain\WeightedSegmentPicker;
use Gameply\LuckyWheel\Domain\WheelConfiguration;
use Gameply\LuckyWheel\Models\LuckyWheelAction;
use Gameply\LuckyWheel\Models\LuckyWheelEvent;
use Gameply\LuckyWheel\Models\LuckyWheelSegment;
use Gameply\LuckyWheel\Models\LuckyWheelSpin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class LuckyWheelSpinService
{
    public function __construct(private readonly RandomIntegerGenerator $random)
    {
    }

    public function createSpin(string $playerId): LuckyWheelSpin
    {
        return DB::transaction(function () use ($playerId): LuckyWheelSpin {
            DB::table('lucky_wheel_player_locks')->insertOrIgnore([
                'player_id' => $playerId,
                'created_at' => now(),
            ]);

            DB::table('lucky_wheel_player_locks')
                ->where('player_id', $playerId)
                ->lockForUpdate()
                ->first();

            $spinsThisHour = LuckyWheelSpin::query()
                ->where('player_id', $playerId)
                ->where('created_at', '>=', now()->subHour())
                ->count();

            if ($spinsThisHour >= (int) config('lucky-wheel.max_spins_per_hour', 30)) {
                throw ValidationException::withMessages(['spin' => 'You have reached the practice spin limit. Try again later.']);
            }

            $activeSpin = LuckyWheelSpin::query()
                ->where('player_id', $playerId)
                ->where('status', 'spin_open')
                ->lockForUpdate()
                ->first();

            if ($activeSpin !== null) {
                throw ValidationException::withMessages(['spin' => 'Resolve your current spin before creating another one.']);
            }

            $segments = LuckyWheelSegment::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('segment_key')
                ->get()
                ->map(static fn (LuckyWheelSegment $segment): array => $segment->only([
                    'segment_key',
                    'label',
                    'weight',
                    'practice_score',
                    'color',
                    'sort_order',
                    'is_active',
                ]))
                ->all();

            try {
                $snapshot = WheelConfiguration::canonicalize($segments);
            } catch (InvalidArgumentException $exception) {
                throw ValidationException::withMessages(['segments' => $exception->getMessage()]);
            }

            $configHash = WheelConfiguration::hash($snapshot);
            $winningSegment = WeightedSegmentPicker::pick($snapshot, $this->random);
            $uuid = (string) Str::uuid();
            $nonce = bin2hex(random_bytes(32));
            $commitment = hash('sha256', implode('|', [
                'gameply.lucky-wheel.v1',
                $uuid,
                $nonce,
                $configHash,
                $winningSegment['segment_key'],
            ]));

            $spin = LuckyWheelSpin::query()->create([
                'uuid' => $uuid,
                'player_id' => $playerId,
                'status' => 'spin_open',
                'segment_snapshot' => $snapshot,
                'winning_segment' => $winningSegment,
                'nonce' => $nonce,
                'config_hash' => $configHash,
                'commitment' => $commitment,
                'state_version' => 1,
            ]);

            $this->recordEvent($spin, 'spin.created', $playerId, [
                'commitment' => $commitment,
                'config_hash' => $configHash,
            ]);

            return $spin->refresh();
        });
    }

    public function resolve(
        LuckyWheelSpin $spin,
        string $playerId,
        string $idempotencyKey,
        int $stateVersion,
    ): LuckyWheelSpin {
        return DB::transaction(function () use ($spin, $playerId, $idempotencyKey, $stateVersion): LuckyWheelSpin {
            $locked = LuckyWheelSpin::query()
                ->whereKey($spin->getKey())
                ->where('player_id', $playerId)
                ->lockForUpdate()
                ->firstOrFail();

            $existing = LuckyWheelAction::query()
                ->where('spin_id', $locked->getKey())
                ->where('player_id', $playerId)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                if ((int) $existing->state_version !== $stateVersion) {
                    throw ValidationException::withMessages(['spin' => 'This idempotency key was already used for another spin state.']);
                }

                return $locked->refresh();
            }

            if ($locked->status !== 'spin_open') {
                throw ValidationException::withMessages(['spin' => 'This spin has already been resolved.']);
            }

            if ((int) $locked->state_version !== $stateVersion) {
                throw ValidationException::withMessages(['state_version' => 'The spin changed. Refresh and try again.']);
            }

            LuckyWheelAction::query()->create([
                'spin_id' => $locked->getKey(),
                'player_id' => $playerId,
                'idempotency_key' => $idempotencyKey,
                'state_version' => $stateVersion,
                'created_at' => now(),
            ]);

            $score = (int) $locked->winning_segment['practice_score'];
            $locked->forceFill([
                'status' => 'resolved',
                'score_awarded' => max(0, $score),
                'resolved_at' => now(),
                'state_version' => $stateVersion + 1,
            ])->save();

            $this->recordEvent($locked, 'spin.resolved', $playerId, [
                'segment_key' => $locked->winning_segment['segment_key'],
                'score_awarded' => max(0, $score),
            ]);

            return $locked->refresh();
        });
    }

    private function recordEvent(LuckyWheelSpin $spin, string $eventType, ?string $actorId, array $metadata = []): void
    {
        LuckyWheelEvent::query()->create([
            'spin_id' => $spin->getKey(),
            'event_type' => $eventType,
            'actor_id' => $actorId,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
