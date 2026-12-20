<?php

declare(strict_types=1);

namespace Gameply\SicBo\Tests\Feature;

use Gameply\SicBo\Domain\DiceRoll;
use Gameply\SicBo\Models\SicBoRound;
use Gameply\SicBo\Services\SicBoRoundService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class SicBoRoundServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_round_commits_and_hides_dice_and_nonce(): void
    {
        $round = app(SicBoRoundService::class)->createRound('player-1');

        $this->assertSame('prediction_open', $round->status);
        $this->assertCount(3, $round->dice);
        $this->assertSame(64, strlen($round->commitment));
        $this->assertSame($round->commitment, DiceRoll::commitment($round->uuid, $round->nonce, $round->dice));
        $this->assertArrayNotHasKey('dice', $round->toArray());
        $this->assertArrayNotHasKey('nonce', $round->toArray());
        $this->assertDatabaseHas('sic_bo_player_locks', ['player_id' => 'player-1']);
    }

    public function test_prediction_resolves_and_reveals_result_with_practice_score(): void
    {
        $round = $this->makeRound([6, 6, 6]);
        $resolved = app(SicBoRoundService::class)->predict($round, 'player-1', 'any_triple', null, 'triple-prediction', 1);

        $this->assertSame('resolved', $resolved->status);
        $this->assertTrue($resolved->matched);
        $this->assertSame(40, $resolved->score_awarded);
        $this->assertSame([6, 6, 6], $resolved->dice);
        $this->assertSame(18, $resolved->dice_sum);
    }

    public function test_idempotent_prediction_retry_returns_original_result(): void
    {
        $round = $this->makeRound([1, 2, 3]);
        $service = app(SicBoRoundService::class);

        $first = $service->predict($round, 'player-1', 'exact_total', 6, 'same-prediction', 1);
        $retry = $service->predict($round, 'player-1', 'exact_total', 6, 'same-prediction', 1);

        $this->assertSame($first->matched, $retry->matched);
        $this->assertDatabaseCount('sic_bo_actions', 1);
    }

    public function test_changed_prediction_and_second_open_round_are_rejected(): void
    {
        $service = app(SicBoRoundService::class);
        $round = $this->makeRound([1, 2, 3]);
        $service->predict($round, 'player-1', 'exact_total', 6, 'first', 1);

        try {
            $service->predict($round, 'player-1', 'exact_total', 7, 'second', 1);
            $this->fail('A resolved round must reject another prediction.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $service->createRound('player-2');
        $this->expectException(ValidationException::class);
        $service->createRound('player-2');
    }

    public function test_round_creation_respects_hourly_quota(): void
    {
        config()->set('sic-bo.max_rounds_per_hour', 1);
        $service = app(SicBoRoundService::class);
        $round = $service->createRound('player-1');
        $round->forceFill(['status' => 'resolved'])->save();

        $this->expectException(ValidationException::class);
        $service->createRound('player-1');
    }

    private function makeRound(array $dice): SicBoRound
    {
        $uuid = (string) Str::uuid();
        $nonce = bin2hex(random_bytes(32));

        return SicBoRound::query()->create([
            'uuid' => $uuid,
            'player_id' => 'player-1',
            'status' => 'prediction_open',
            'dice' => $dice,
            'nonce' => $nonce,
            'commitment' => DiceRoll::commitment($uuid, $nonce, $dice),
            'state_version' => 1,
        ]);
    }
}
