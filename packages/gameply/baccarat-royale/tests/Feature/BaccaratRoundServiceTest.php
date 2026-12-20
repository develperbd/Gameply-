<?php

declare(strict_types=1);

namespace Gameply\BaccaratRoyale\Tests\Feature;

use Gameply\BaccaratRoyale\Domain\BaccaratShoe;
use Gameply\BaccaratRoyale\Models\BaccaratRound;
use Gameply\BaccaratRoyale\Services\BaccaratRoundService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class BaccaratRoundServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_round_stores_eight_deck_shoe_commitment_and_audit_event(): void
    {
        $round = app(BaccaratRoundService::class)->createRound('player-1');

        $this->assertSame('prediction_open', $round->status);
        $this->assertCount(416, $round->shoe);
        $this->assertSame(64, strlen($round->shoe_commitment));
        $this->assertArrayNotHasKey('shoe', $round->toArray());
        $this->assertDatabaseHas('baccarat_events', [
            'round_id' => $round->id,
            'event_type' => 'round.created',
        ]);
    }

    public function test_player_and_banker_third_card_rules_settle_correctly(): void
    {
        $shoe = $this->shoeWith([
            ['deck' => 0, 'rank' => '2', 'suit' => 'clubs'],
            ['deck' => 0, 'rank' => '2', 'suit' => 'spades'],
            ['deck' => 0, 'rank' => '3', 'suit' => 'diamonds'],
            ['deck' => 0, 'rank' => '2', 'suit' => 'hearts'],
            ['deck' => 0, 'rank' => '7', 'suit' => 'clubs'],
            ['deck' => 0, 'rank' => '4', 'suit' => 'spades'],
        ]);
        $round = $this->makeRound($shoe);

        $settled = app(BaccaratRoundService::class)->submitPrediction($round, 'player-1', 'banker', 'banker-pick', 1);

        $this->assertSame('settled', $settled->status);
        $this->assertSame(2, $settled->player_total);
        $this->assertSame(8, $settled->banker_total);
        $this->assertSame('banker', $settled->outcome);
        $this->assertSame(100, $settled->score_awarded);
        $this->assertCount(3, $settled->player_cards);
        $this->assertCount(3, $settled->banker_cards);
    }

    public function test_natural_nine_stops_all_draws_and_awards_correct_prediction(): void
    {
        $shoe = $this->shoeWith([
            ['deck' => 0, 'rank' => '4', 'suit' => 'clubs'],
            ['deck' => 0, 'rank' => '3', 'suit' => 'spades'],
            ['deck' => 0, 'rank' => '5', 'suit' => 'diamonds'],
            ['deck' => 0, 'rank' => '4', 'suit' => 'hearts'],
        ]);
        $round = $this->makeRound($shoe);

        $settled = app(BaccaratRoundService::class)->submitPrediction($round, 'player-1', 'player', 'natural-pick', 1);

        $this->assertSame(9, $settled->player_total);
        $this->assertSame(7, $settled->banker_total);
        $this->assertSame(4, $settled->draw_index);
        $this->assertSame('player', $settled->outcome);
        $this->assertSame(100, $settled->score_awarded);
    }

    public function test_correct_tie_prediction_awards_non_cash_tie_score(): void
    {
        $shoe = $this->shoeWith([
            ['deck' => 0, 'rank' => '5', 'suit' => 'clubs'],
            ['deck' => 0, 'rank' => '4', 'suit' => 'spades'],
            ['deck' => 0, 'rank' => '3', 'suit' => 'diamonds'],
            ['deck' => 0, 'rank' => '4', 'suit' => 'hearts'],
        ]);
        $round = $this->makeRound($shoe);

        $settled = app(BaccaratRoundService::class)->submitPrediction($round, 'player-1', 'tie', 'tie-pick', 1);

        $this->assertSame('tie', $settled->outcome);
        $this->assertSame(8, $settled->player_total);
        $this->assertSame(8, $settled->banker_total);
        $this->assertSame(800, $settled->score_awarded);
    }

    public function test_incorrect_prediction_awards_zero_score(): void
    {
        $shoe = $this->shoeWith([
            ['deck' => 0, 'rank' => '5', 'suit' => 'clubs'],
            ['deck' => 0, 'rank' => '4', 'suit' => 'spades'],
            ['deck' => 0, 'rank' => '3', 'suit' => 'diamonds'],
            ['deck' => 0, 'rank' => '4', 'suit' => 'hearts'],
        ]);
        $round = $this->makeRound($shoe);

        $settled = app(BaccaratRoundService::class)->submitPrediction($round, 'player-1', 'banker', 'wrong-pick', 1);

        $this->assertSame('tie', $settled->outcome);
        $this->assertSame(0, $settled->score_awarded);
    }

    public function test_prediction_retry_does_not_deal_another_hand(): void
    {
        $shoe = $this->shoeWith([
            ['deck' => 0, 'rank' => '4', 'suit' => 'clubs'],
            ['deck' => 0, 'rank' => '3', 'suit' => 'spades'],
            ['deck' => 0, 'rank' => '5', 'suit' => 'diamonds'],
            ['deck' => 0, 'rank' => '4', 'suit' => 'hearts'],
        ]);
        $round = $this->makeRound($shoe);
        $service = app(BaccaratRoundService::class);

        $first = $service->submitPrediction($round, 'player-1', 'player', 'same-key', 1);
        $retry = $service->submitPrediction($round, 'player-1', 'player', 'same-key', 1);

        $this->assertSame($first->player_cards, $retry->player_cards);
        $this->assertSame($first->banker_cards, $retry->banker_cards);
        $this->assertDatabaseCount('baccarat_actions', 1);
    }

    public function test_stale_prediction_state_is_rejected(): void
    {
        $round = $this->makeRound($this->shoeWith([]));

        $this->expectException(ValidationException::class);
        app(BaccaratRoundService::class)->submitPrediction($round, 'player-1', 'player', 'stale-key', 2);
    }

    public function test_player_cannot_submit_prediction_for_another_players_round(): void
    {
        $round = $this->makeRound($this->shoeWith([]));

        $this->expectException(ModelNotFoundException::class);
        app(BaccaratRoundService::class)->submitPrediction($round, 'player-2', 'player', 'foreign-key', 1);
    }

    public function test_player_cannot_open_a_second_round_while_prediction_is_open(): void
    {
        $this->makeRound($this->shoeWith([]));

        $this->expectException(ValidationException::class);
        app(BaccaratRoundService::class)->createRound('player-1');
    }

    private function makeRound(array $shoe): BaccaratRound
    {
        return BaccaratRound::query()->create([
            'uuid' => (string) Str::uuid(),
            'player_id' => 'player-1',
            'status' => 'prediction_open',
            'prediction' => null,
            'player_cards' => [],
            'banker_cards' => [],
            'shoe' => $shoe,
            'shoe_commitment' => BaccaratShoe::commitment($shoe),
            'draw_index' => 0,
            'state_version' => 1,
        ]);
    }

    private function shoeWith(array $prefix): array
    {
        $cards = $prefix;
        $used = [];

        foreach ($prefix as $card) {
            $used[$card['deck'].'-'.$card['rank'].'-'.$card['suit']] = true;
        }

        foreach (range(0, 7) as $deck) {
            foreach (['clubs', 'diamonds', 'hearts', 'spades'] as $suit) {
                foreach (['A', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K'] as $rank) {
                    $key = $deck.'-'.$rank.'-'.$suit;

                    if (isset($used[$key])) {
                        continue;
                    }

                    $cards[] = ['deck' => $deck, 'rank' => $rank, 'suit' => $suit];
                    $used[$key] = true;
                }
            }
        }

        return array_slice($cards, 0, 416);
    }
}
