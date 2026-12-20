<?php

declare(strict_types=1);

namespace Gameply\CaribbeanPoker\Tests\Feature;

use Gameply\CaribbeanPoker\Domain\PokerDeck;
use Gameply\CaribbeanPoker\Models\CaribbeanPokerRound;
use Gameply\CaribbeanPoker\Services\CaribbeanPokerRoundService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class CaribbeanPokerRoundServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_round_deals_two_five_card_hands_and_hides_dealer_cards(): void
    {
        $round = app(CaribbeanPokerRoundService::class)->createRound('player-1');

        $this->assertSame('decision_open', $round->status);
        $this->assertCount(5, $round->player_cards);
        $this->assertCount(5, $round->dealer_cards);
        $this->assertSame($round->dealer_cards[0], $round->dealer_up_card);
        $this->assertSame(64, strlen($round->deck_commitment));
        $this->assertArrayNotHasKey('dealer_cards', $round->toArray());
        $this->assertArrayNotHasKey('deck', $round->toArray());
        $this->assertDatabaseHas('caribbean_poker_player_locks', ['player_id' => 'player-1']);
        $this->assertDatabaseHas('caribbean_poker_events', [
            'round_id' => $round->id,
            'event_type' => 'round.created',
        ]);
    }

    public function test_continue_awards_practice_score_when_dealer_does_not_qualify(): void
    {
        $round = $this->makeRound(
            [
                ['rank' => 'A', 'suit' => 'clubs'],
                ['rank' => 'A', 'suit' => 'diamonds'],
                ['rank' => 'A', 'suit' => 'hearts'],
                ['rank' => 'A', 'suit' => 'spades'],
                ['rank' => 'K', 'suit' => 'clubs'],
            ],
            [
                ['rank' => '2', 'suit' => 'diamonds'],
                ['rank' => '4', 'suit' => 'hearts'],
                ['rank' => '6', 'suit' => 'spades'],
                ['rank' => '8', 'suit' => 'clubs'],
                ['rank' => '10', 'suit' => 'diamonds'],
            ],
        );

        $resolved = app(CaribbeanPokerRoundService::class)->decide($round, 'player-1', 'continue', 'continue-no-qualify', 1);

        $this->assertSame('resolved', $resolved->status);
        $this->assertFalse($resolved->dealer_qualifies);
        $this->assertSame('dealer_not_qualified', $resolved->outcome);
        $this->assertSame(20, $resolved->score_awarded);
    }

    public function test_continue_awards_win_score_when_player_beats_qualified_dealer(): void
    {
        $round = $this->makeRound(
            [
                ['rank' => 'A', 'suit' => 'clubs'],
                ['rank' => 'A', 'suit' => 'diamonds'],
                ['rank' => 'A', 'suit' => 'hearts'],
                ['rank' => 'A', 'suit' => 'spades'],
                ['rank' => '2', 'suit' => 'clubs'],
            ],
            [
                ['rank' => 'K', 'suit' => 'clubs'],
                ['rank' => 'K', 'suit' => 'diamonds'],
                ['rank' => '3', 'suit' => 'hearts'],
                ['rank' => '5', 'suit' => 'spades'],
                ['rank' => '7', 'suit' => 'clubs'],
            ],
        );

        $resolved = app(CaribbeanPokerRoundService::class)->decide($round, 'player-1', 'continue', 'continue-player-win', 1);

        $this->assertTrue($resolved->dealer_qualifies);
        $this->assertSame('player_win', $resolved->outcome);
        $this->assertSame(50, $resolved->score_awarded);
    }

    public function test_continue_awards_tie_score_for_equal_hands(): void
    {
        $round = $this->makeRound(
            [
                ['rank' => 'A', 'suit' => 'clubs'],
                ['rank' => 'K', 'suit' => 'diamonds'],
                ['rank' => 'Q', 'suit' => 'hearts'],
                ['rank' => 'J', 'suit' => 'spades'],
                ['rank' => '9', 'suit' => 'clubs'],
            ],
            [
                ['rank' => 'A', 'suit' => 'spades'],
                ['rank' => 'K', 'suit' => 'hearts'],
                ['rank' => 'Q', 'suit' => 'clubs'],
                ['rank' => 'J', 'suit' => 'diamonds'],
                ['rank' => '9', 'suit' => 'hearts'],
            ],
        );

        $resolved = app(CaribbeanPokerRoundService::class)->decide($round, 'player-1', 'continue', 'continue-tie', 1);

        $this->assertSame('tie', $resolved->outcome);
        $this->assertSame(15, $resolved->score_awarded);
    }

    public function test_continue_awards_zero_when_player_loses_to_qualified_dealer(): void
    {
        $round = $this->makeRound(
            [
                ['rank' => '2', 'suit' => 'clubs'],
                ['rank' => '2', 'suit' => 'diamonds'],
                ['rank' => '4', 'suit' => 'hearts'],
                ['rank' => '6', 'suit' => 'spades'],
                ['rank' => '8', 'suit' => 'clubs'],
            ],
            [
                ['rank' => 'K', 'suit' => 'clubs'],
                ['rank' => 'K', 'suit' => 'diamonds'],
                ['rank' => 'K', 'suit' => 'hearts'],
                ['rank' => '3', 'suit' => 'spades'],
                ['rank' => '3', 'suit' => 'clubs'],
            ],
        );

        $resolved = app(CaribbeanPokerRoundService::class)->decide($round, 'player-1', 'continue', 'continue-player-loss', 1);

        $this->assertSame('player_loss', $resolved->outcome);
        $this->assertSame(0, $resolved->score_awarded);
    }

    public function test_fold_awards_zero_when_dealer_does_not_qualify(): void
    {
        $round = $this->makeRound(
            [
                ['rank' => 'A', 'suit' => 'clubs'],
                ['rank' => 'A', 'suit' => 'diamonds'],
                ['rank' => 'A', 'suit' => 'hearts'],
                ['rank' => 'A', 'suit' => 'spades'],
                ['rank' => 'K', 'suit' => 'clubs'],
            ],
            [
                ['rank' => '2', 'suit' => 'diamonds'],
                ['rank' => '4', 'suit' => 'hearts'],
                ['rank' => '6', 'suit' => 'spades'],
                ['rank' => '8', 'suit' => 'clubs'],
                ['rank' => '10', 'suit' => 'diamonds'],
            ],
        );

        $resolved = app(CaribbeanPokerRoundService::class)->decide($round, 'player-1', 'fold', 'fold-bad', 1);

        $this->assertSame('bad_fold', $resolved->outcome);
        $this->assertSame(0, $resolved->score_awarded);
    }

    public function test_fold_awards_good_fold_score_when_qualified_dealer_would_win(): void
    {
        $round = $this->makeRound(
            [
                ['rank' => '2', 'suit' => 'clubs'],
                ['rank' => '2', 'suit' => 'diamonds'],
                ['rank' => '4', 'suit' => 'hearts'],
                ['rank' => '6', 'suit' => 'spades'],
                ['rank' => '8', 'suit' => 'clubs'],
            ],
            [
                ['rank' => 'K', 'suit' => 'clubs'],
                ['rank' => 'K', 'suit' => 'diamonds'],
                ['rank' => 'K', 'suit' => 'hearts'],
                ['rank' => '3', 'suit' => 'spades'],
                ['rank' => '3', 'suit' => 'clubs'],
            ],
        );

        $resolved = app(CaribbeanPokerRoundService::class)->decide($round, 'player-1', 'fold', 'fold-good', 1);

        $this->assertSame('good_fold', $resolved->outcome);
        $this->assertSame(20, $resolved->score_awarded);
    }

    public function test_idempotent_decision_retry_returns_same_result_and_cannot_be_changed(): void
    {
        $round = $this->makeRound(
            [
                ['rank' => 'A', 'suit' => 'clubs'],
                ['rank' => 'K', 'suit' => 'diamonds'],
                ['rank' => 'Q', 'suit' => 'hearts'],
                ['rank' => 'J', 'suit' => 'spades'],
                ['rank' => '9', 'suit' => 'clubs'],
            ],
            [
                ['rank' => 'A', 'suit' => 'spades'],
                ['rank' => 'K', 'suit' => 'hearts'],
                ['rank' => 'Q', 'suit' => 'clubs'],
                ['rank' => 'J', 'suit' => 'diamonds'],
                ['rank' => '9', 'suit' => 'hearts'],
            ],
        );
        $service = app(CaribbeanPokerRoundService::class);

        $first = $service->decide($round, 'player-1', 'continue', 'same-decision', 1);
        $retry = $service->decide($round, 'player-1', 'continue', 'same-decision', 1);

        $this->assertSame($first->outcome, $retry->outcome);
        $this->assertDatabaseCount('caribbean_poker_actions', 1);

        $this->expectException(ValidationException::class);
        $service->decide($round, 'player-1', 'fold', 'different-decision', 1);
    }

    public function test_stale_state_and_foreign_player_requests_are_rejected(): void
    {
        $round = $this->makeRound(
            [
                ['rank' => 'A', 'suit' => 'clubs'],
                ['rank' => 'K', 'suit' => 'diamonds'],
                ['rank' => 'Q', 'suit' => 'hearts'],
                ['rank' => 'J', 'suit' => 'spades'],
                ['rank' => '9', 'suit' => 'clubs'],
            ],
            [
                ['rank' => 'A', 'suit' => 'spades'],
                ['rank' => 'K', 'suit' => 'hearts'],
                ['rank' => 'Q', 'suit' => 'clubs'],
                ['rank' => 'J', 'suit' => 'diamonds'],
                ['rank' => '9', 'suit' => 'hearts'],
            ],
        );
        $service = app(CaribbeanPokerRoundService::class);

        try {
            $service->decide($round, 'player-2', 'continue', 'foreign-player', 1);
            $this->fail('A foreign player must not resolve this round.');
        } catch (ModelNotFoundException) {
            $this->assertTrue(true);
        }

        $this->expectException(ValidationException::class);
        $service->decide($round, 'player-1', 'continue', 'stale-state', 2);
    }

    public function test_player_cannot_create_a_second_active_round(): void
    {
        $service = app(CaribbeanPokerRoundService::class);
        $service->createRound('player-1');

        $this->expectException(ValidationException::class);
        $service->createRound('player-1');
    }

    public function test_round_creation_respects_configured_hourly_quota(): void
    {
        config()->set('caribbean-poker.max_rounds_per_hour', 1);
        $service = app(CaribbeanPokerRoundService::class);
        $round = $service->createRound('player-1');
        $round->forceFill(['status' => 'resolved'])->save();

        $this->expectException(ValidationException::class);
        $service->createRound('player-1');
    }

    private function makeRound(array $playerCards, array $dealerCards): CaribbeanPokerRound
    {
        $prefix = array_merge($playerCards, $dealerCards);
        $deck = $this->completeDeck($prefix);

        return CaribbeanPokerRound::query()->create([
            'uuid' => (string) Str::uuid(),
            'player_id' => 'player-1',
            'status' => 'decision_open',
            'player_cards' => $playerCards,
            'dealer_up_card' => $dealerCards[0],
            'dealer_cards' => $dealerCards,
            'deck' => $deck,
            'deck_commitment' => PokerDeck::commitment($deck),
            'state_version' => 1,
        ]);
    }

    private function completeDeck(array $prefix): array
    {
        $cards = $prefix;
        $used = [];

        foreach ($prefix as $card) {
            $used[$card['rank'].'-'.$card['suit']] = true;
        }

        foreach (['clubs', 'diamonds', 'hearts', 'spades'] as $suit) {
            foreach (['2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K', 'A'] as $rank) {
                $key = $rank.'-'.$suit;

                if (isset($used[$key])) {
                    continue;
                }

                $cards[] = ['rank' => $rank, 'suit' => $suit];
                $used[$key] = true;
            }
        }

        return array_slice($cards, 0, 52);
    }
}
