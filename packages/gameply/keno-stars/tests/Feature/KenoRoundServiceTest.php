<?php

declare(strict_types=1);

namespace Gameply\KenoStars\Tests\Feature;

use Gameply\KenoStars\Domain\NumberPool;
use Gameply\KenoStars\Models\KenoStarsRound;
use Gameply\KenoStars\Services\KenoRoundService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class KenoRoundServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_round_commits_and_hides_twenty_number_draw_and_nonce(): void
    {
        $round = app(KenoRoundService::class)->createRound('player-1');

        $this->assertSame('selection_open', $round->status);
        $this->assertCount(20, $round->draw);
        $this->assertCount(20, array_unique($round->draw));
        $this->assertSame(64, strlen($round->commitment));
        $this->assertSame($round->commitment, NumberPool::commitment($round->uuid, $round->nonce, $round->draw));
        $this->assertArrayNotHasKey('draw', $round->toArray());
        $this->assertArrayNotHasKey('nonce', $round->toArray());
        $this->assertDatabaseHas('keno_stars_player_locks', ['player_id' => 'player-1']);
    }

    public function test_five_matching_numbers_resolve_and_award_maximum_practice_score(): void
    {
        $round = $this->makeRound(range(1, 20));
        $resolved = app(KenoRoundService::class)->submitSelection($round, 'player-1', [5, 4, 3, 2, 1], 'all-five', 1);

        $this->assertSame('resolved', $resolved->status);
        $this->assertSame([1, 2, 3, 4, 5], $resolved->player_picks);
        $this->assertSame([1, 2, 3, 4, 5], $resolved->match_numbers);
        $this->assertSame(5, $resolved->match_count);
        $this->assertSame(50, $resolved->score_awarded);
        $this->assertSame(range(1, 20), $resolved->draw);
    }

    public function test_selection_retry_is_idempotent_and_changed_selection_is_rejected(): void
    {
        $round = $this->makeRound(range(1, 20));
        $service = app(KenoRoundService::class);

        $first = $service->submitSelection($round, 'player-1', [1, 2, 3, 4, 5], 'same-picks', 1);
        $retry = $service->submitSelection($round, 'player-1', [5, 4, 3, 2, 1], 'same-picks', 1);

        $this->assertSame($first->match_count, $retry->match_count);
        $this->assertDatabaseCount('keno_stars_actions', 1);

        $this->expectException(ValidationException::class);
        $service->submitSelection($round, 'player-1', [6, 7, 8, 9, 10], 'changed-picks', 1);
    }

    public function test_active_round_and_hourly_quota_are_enforced(): void
    {
        $service = app(KenoRoundService::class);
        $service->createRound('player-1');

        try {
            $service->createRound('player-1');
            $this->fail('A second active round was accepted.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        config()->set('keno-stars.max_rounds_per_hour', 1);
        $round = $service->createRound('player-2');
        $round->forceFill(['status' => 'resolved'])->save();

        $this->expectException(ValidationException::class);
        $service->createRound('player-2');
    }

    private function makeRound(array $draw): KenoStarsRound
    {
        $uuid = (string) Str::uuid();
        $nonce = bin2hex(random_bytes(32));
        sort($draw);

        return KenoStarsRound::query()->create([
            'uuid' => $uuid,
            'player_id' => 'player-1',
            'status' => 'selection_open',
            'draw' => $draw,
            'nonce' => $nonce,
            'commitment' => NumberPool::commitment($uuid, $nonce, $draw),
            'state_version' => 1,
        ]);
    }
}
