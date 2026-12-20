<?php

declare(strict_types=1);

namespace Gameply\ThreeCardPoker\Tests\Feature;

use Gameply\ThreeCardPoker\Domain\PokerDeck;
use Gameply\ThreeCardPoker\Models\ThreeCardPokerRound;
use Gameply\ThreeCardPoker\Services\ThreeCardPokerRoundService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ThreeCardPokerRoundServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_round_deals_three_cards_and_hides_two_dealer_cards(): void
    {
        $round = app(ThreeCardPokerRoundService::class)->createRound('player-1');

        $this->assertSame('decision_open', $round->status);
        $this->assertCount(3, $round->player_cards);
        $this->assertCount(3, $round->dealer_cards);
        $this->assertSame($round->dealer_cards[0], $round->dealer_up_card);
        $this->assertSame(64, strlen($round->deck_commitment));
        $this->assertArrayNotHasKey('dealer_cards', $round->toArray());
        $this->assertArrayNotHasKey('deck', $round->toArray());
        $this->assertDatabaseHas('three_card_poker_player_locks', ['player_id' => 'player-1']);
    }

    public function test_continue_awards_score_when_dealer_does_not_qualify(): void
    {
        $round = $this->makeRound(
            [
                ['rank' => '2', 'suit' => 'clubs'],
                ['rank' => '2', 'suit' => 'diamonds'],
                ['rank' => '5', 'suit' => 'hearts'],
            ],
            [
                ['rank' => '10', 'suit' => 'clubs'],
                ['rank' => '8', 'suit' => 'diamonds'],
                ['rank' => '4', 'suit' => 'hearts'],
            ],
        );

        $resolved = app(ThreeCardPokerRoundService::class)->decide($round, 'player-1', 'continue', 'no-qualify', 1);

        $this->assertFalse($resolved->dealer_qualifies);
        $this->assertSame('dealer_not_qualified', $resolved->outcome);
        $this->assertSame(20, $resolved->score_awarded);
    }

    public function test_continue_awards_win_score_against_qualified_dealer(): void
    {
        $round = $this->makeRound(
            [
                ['rank' => 'A', 'suit' => 'clubs'],
                ['rank' => 'A', 'suit' => 'diamonds'],
                ['rank' => 'A', 'suit' => 'hearts'],
            ],
            [
                ['rank' => 'K', 'suit' => 'clubs'],
                ['rank' => 'K', 'suit' => 'diamonds'],
                ['rank' => '3', 'suit' => 'hearts'],
            ],
        );

        $resolved = app(ThreeCardPokerRoundService::class)->decide($round, 'player-1', 'continue', 'player-win', 1);

        $this->assertTrue($resolved->dealer_qualifies);
        $this->assertSame('player_win', $resolved->outcome);
        $this->assertSame(40, $resolved->score_awarded);
    }

    public function test_fold_good_is_scored_and_idempotent_retry_returns_same_result(): void
    {
        $round = $this->makeRound(
            [
                ['rank' => '2', 'suit' => 'clubs'],
                ['rank' => '5', 'suit' => 'diamonds'],
                ['rank' => '8', 'suit' => 'hearts'],
            ],
            [
                ['rank' => 'Q', 'suit' => 'clubs'],
                ['rank' => 'Q', 'suit' => 'diamonds'],
                ['rank' => '3', 'suit' => 'hearts'],
            ],
        );
        $service = app(ThreeCardPokerRoundService::class);

        $first = $service->decide($round, 'player-1', 'fold', 'fold-once', 1);
        $retry = $service->decide($round, 'player-1', 'fold', 'fold-once', 1);

        $this->assertSame('good_fold', $first->outcome);
        $this->assertSame(15, $first->score_awarded);
        $this->assertSame($first->outcome, $retry->outcome);
        $this->assertDatabaseCount('three_card_poker_actions', 1);
    }

    public function test_second_active_round_is_rejected(): void
    {
        $service = app(ThreeCardPokerRoundService::class);
        $service->createRound('player-1');

        $this->expectException(ValidationException::class);
        $service->createRound('player-1');
    }

    public function test_round_creation_respects_hourly_quota(): void
    {
        config()->set('three-card-poker.max_rounds_per_hour', 1);
        $service = app(ThreeCardPokerRoundService::class);
        $round = $service->createRound('player-1');
        $round->forceFill(['status' => 'resolved'])->save();

        $this->expectException(ValidationException::class);
        $service->createRound('player-1');
    }

    private function makeRound(array $playerCards, array $dealerCards): ThreeCardPokerRound
    {
        $prefix = array_merge($playerCards, $dealerCards);
        $deck = $this->completeDeck($prefix);

        return ThreeCardPokerRound::query()->create([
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
