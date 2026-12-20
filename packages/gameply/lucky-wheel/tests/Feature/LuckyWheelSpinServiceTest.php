<?php

declare(strict_types=1);

namespace Gameply\LuckyWheel\Tests\Feature;

use Gameply\LuckyWheel\Contracts\RandomIntegerGenerator;
use Gameply\LuckyWheel\Models\LuckyWheelSegment;
use Gameply\LuckyWheel\Models\LuckyWheelSpin;
use Gameply\LuckyWheel\Services\LuckyWheelSpinService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class LuckyWheelSpinServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_spin_commits_result_and_hides_winner_and_nonce(): void
    {
        $spin = app(LuckyWheelSpinService::class)->createSpin('player-1');

        $this->assertSame('spin_open', $spin->status);
        $this->assertCount(8, $spin->segment_snapshot);
        $this->assertSame(64, strlen($spin->config_hash));
        $this->assertSame(64, strlen($spin->commitment));
        $expectedCommitment = hash('sha256', implode('|', ['gameply.lucky-wheel.v1', $spin->uuid, $spin->nonce, $spin->config_hash, $spin->winning_segment['segment_key']]));
        $this->assertSame($expectedCommitment, $spin->commitment);
        $this->assertArrayNotHasKey('winning_segment', $spin->toArray());
        $this->assertArrayNotHasKey('nonce', $spin->toArray());
        $this->assertDatabaseHas('lucky_wheel_player_locks', ['player_id' => 'player-1']);
    }

    public function test_resolve_reveals_committed_segment_and_awards_snapshot_score(): void
    {
        $random = new class implements RandomIntegerGenerator
        {
            public function between(int $minimum, int $maximum): int
            {
                return $minimum;
            }
        };

        $service = new LuckyWheelSpinService($random);
        $spin = $service->createSpin('player-2');
        $expected = $spin->winning_segment;

        $resolved = $service->resolve($spin, 'player-2', 'spin-once', 1);

        $this->assertSame('resolved', $resolved->status);
        $this->assertSame($expected, $resolved->winning_segment);
        $this->assertSame($expected['practice_score'], $resolved->score_awarded);
        $this->assertSame(64, strlen($resolved->nonce));
    }

    public function test_resolve_is_idempotent_and_active_spin_is_enforced(): void
    {
        $service = app(LuckyWheelSpinService::class);
        $spin = $service->createSpin('player-3');

        try {
            $service->createSpin('player-3');
            $this->fail('A second active spin was accepted.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $first = $service->resolve($spin, 'player-3', 'same-spin', 1);
        $retry = $service->resolve($spin, 'player-3', 'same-spin', 1);

        $this->assertSame($first->winning_segment, $retry->winning_segment);
        $this->assertDatabaseCount('lucky_wheel_actions', 1);
    }

    public function test_spin_uses_immutable_segment_snapshot_after_manager_edits(): void
    {
        $spin = app(LuckyWheelSpinService::class)->createSpin('player-5');
        $original = $spin->segment_snapshot[0];
        $segment = LuckyWheelSegment::query()->where('segment_key', $original['segment_key'])->firstOrFail();
        $segment->forceFill(['label' => 'Changed Later', 'weight' => 1])->save();

        $this->assertSame($original['label'], $spin->fresh()->segment_snapshot[0]['label']);
        $this->assertSame($original['weight'], $spin->fresh()->segment_snapshot[0]['weight']);
    }

    public function test_hourly_spin_quota_is_enforced(): void
    {
        config()->set('lucky-wheel.max_spins_per_hour', 1);
        $service = app(LuckyWheelSpinService::class);
        $spin = $service->createSpin('player-4');
        $service->resolve($spin, 'player-4', 'first-spin', 1);

        $this->expectException(ValidationException::class);
        $service->createSpin('player-4');
    }
}
