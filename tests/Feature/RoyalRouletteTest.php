<?php

declare(strict_types=1);

namespace Tests\Feature;

use Gameply\RoyalRoulette\Domain\RouletteWheel;
use Gameply\RoyalRoulette\Services\RouletteRoundService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class RoyalRouletteTest extends TestCase
{
    use RefreshDatabase;

    public function test_round_commitment_hides_seed_until_resolution_and_can_be_verified(): void
    {
        $round = app(RouletteRoundService::class)->createRound(10);

        $this->assertSame('open', $round->status);
        $this->assertDatabaseHas('royal_roulette_events', ['round_id' => $round->id, 'event_type' => 'round.created']);
        $this->assertSame(64, strlen($round->commitment));
        $this->assertNotSame('', $round->secret_seed);
        $this->assertArrayNotHasKey('secret_seed', $round->toArray());

        $this->travel(11)->seconds();
        $resolved = app(RouletteRoundService::class)->resolve($round);

        $expected = hash('sha256', implode('|', [
            'gameply.royal-roulette.v1',
            $resolved->uuid,
            $resolved->secret_seed,
            (string) $resolved->result,
        ]));

        $this->assertSame('resolved', $resolved->status);
        $this->assertSame($resolved->commitment, $expected);
        $this->assertGreaterThanOrEqual(0, $resolved->result);
        $this->assertLessThanOrEqual(36, $resolved->result);
    }

    public function test_a_second_round_cannot_open_while_another_round_is_active(): void
    {
        $service = app(RouletteRoundService::class);
        $service->createRound(60);

        $this->expectException(ValidationException::class);
        $service->createRound(60);
    }

    public function test_player_can_submit_exactly_one_idempotent_prediction_per_round(): void
    {
        $service = app(RouletteRoundService::class);
        $round = $service->createRound(60);
        $selections = [
            ['type' => 'number', 'value' => 17],
            ['type' => 'color', 'value' => 'black'],
        ];

        $first = $service->submitPrediction($round, 'player-42', 'request-abc', $selections);
        $retry = $service->submitPrediction($round, 'player-42', 'request-abc', $selections);

        $this->assertSame($first->getKey(), $retry->getKey());
        $this->assertDatabaseCount('royal_roulette_predictions', 1);
        $this->assertDatabaseHas('royal_roulette_events', ['round_id' => $round->id, 'event_type' => 'prediction.submitted']);
    }

    public function test_player_cannot_change_an_existing_prediction_with_a_new_request_key(): void
    {
        $service = app(RouletteRoundService::class);
        $round = $service->createRound(60);
        $service->submitPrediction($round, 'player-42', 'request-one', [
            ['type' => 'number', 'value' => 17],
        ]);

        $this->expectException(ValidationException::class);
        $service->submitPrediction($round, 'player-42', 'request-two', [
            ['type' => 'number', 'value' => 18],
        ]);
    }

    public function test_prediction_is_rejected_after_round_expiry(): void
    {
        $service = app(RouletteRoundService::class);
        $round = $service->createRound(10);
        $this->travel(11)->seconds();

        $this->expectException(ValidationException::class);
        $service->submitPrediction($round, 'player-42', 'request-expired', [
            ['type' => 'number', 'value' => 17],
        ]);
    }

    public function test_resolving_a_round_marks_prediction_outcomes(): void
    {
        $service = app(RouletteRoundService::class);
        $round = $service->createRound(10);
        $result = (int) $round->result;
        $selections = [['type' => 'number', 'value' => $result]];

        if ($result !== 0) {
            $selections[] = ['type' => 'color', 'value' => RouletteWheel::color($result)];
        }

        $service->submitPrediction($round, 'player-42', 'request-result', $selections);

        $this->travel(11)->seconds();
        $service->resolve($round);

        $prediction = $round->predictions()->firstOrFail();
        $this->assertTrue($prediction->outcomes[0]['correct']);

        if ($result !== 0) {
            $this->assertTrue($prediction->outcomes[1]['correct']);
        }
        $this->assertDatabaseHas('royal_roulette_events', ['round_id' => $round->id, 'event_type' => 'round.resolved']);
    }

    public function test_invalid_prediction_values_are_rejected(): void
    {
        $round = app(RouletteRoundService::class)->createRound(60);

        $this->expectException(ValidationException::class);
        app(RouletteRoundService::class)->submitPrediction($round, 'player-42', 'request-invalid', [
            ['type' => 'number', 'value' => 37],
        ]);
    }
}
