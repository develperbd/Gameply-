<?php

declare(strict_types=1);

namespace Gameply\ClassicBlackjack\Tests\Feature;

use Gameply\ClassicBlackjack\Domain\Deck;
use Gameply\ClassicBlackjack\Models\BlackjackHand;
use Gameply\ClassicBlackjack\Services\BlackjackHandService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class BlackjackHandServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_hand_stores_a_committed_encrypted_deck(): void
    {
        $hand = app(BlackjackHandService::class)->createHand('player-1');

        $this->assertSame(64, strlen($hand->deck_commitment));
        $this->assertCount(52, $hand->deck);
        $this->assertArrayNotHasKey('deck', $hand->toArray());
        $this->assertDatabaseHas('blackjack_events', [
            'hand_id' => $hand->id,
            'event_type' => 'hand.created',
        ]);
    }

    public function test_player_cannot_start_a_second_hand_while_one_is_active(): void
    {
        $this->makeHand($this->deckWith([
            ['rank' => '10', 'suit' => 'clubs'],
            ['rank' => '9', 'suit' => 'spades'],
            ['rank' => '8', 'suit' => 'diamonds'],
            ['rank' => '7', 'suit' => 'hearts'],
        ]));

        $this->expectException(ValidationException::class);
        app(BlackjackHandService::class)->createHand('player-1');
    }

    public function test_hit_to_twenty_one_settles_hand_and_awards_standard_score(): void
    {
        $deck = $this->deckWith([
            ['rank' => '10', 'suit' => 'clubs'],
            ['rank' => '10', 'suit' => 'spades'],
            ['rank' => '6', 'suit' => 'diamonds'],
            ['rank' => '7', 'suit' => 'hearts'],
            ['rank' => '5', 'suit' => 'clubs'],
        ]);
        $hand = $this->makeHand($deck);

        $updated = app(BlackjackHandService::class)->applyAction($hand, 'player-1', 'hit', 'hit-once', 1);

        $this->assertSame('settled', $updated->status);
        $this->assertSame('win', $updated->result);
        $this->assertSame(100, $updated->score_awarded);
        $this->assertCount(3, $updated->player_cards);
        $this->assertDatabaseHas('blackjack_events', [
            'hand_id' => $hand->id,
            'event_type' => 'hand.settled',
        ]);
    }

    public function test_stand_causes_dealer_to_draw_until_seventeen_or_more(): void
    {
        $deck = $this->deckWith([
            ['rank' => '10', 'suit' => 'clubs'],
            ['rank' => '6', 'suit' => 'spades'],
            ['rank' => '8', 'suit' => 'diamonds'],
            ['rank' => '5', 'suit' => 'hearts'],
            ['rank' => '4', 'suit' => 'clubs'],
            ['rank' => '3', 'suit' => 'spades'],
        ]);
        $hand = $this->makeHand($deck);

        $updated = app(BlackjackHandService::class)->applyAction($hand, 'player-1', 'stand', 'stand-once', 1);

        $this->assertSame('settled', $updated->status);
        $this->assertSame('push', $updated->result);
        $this->assertCount(4, $updated->dealer_cards);
    }

    public function test_double_challenge_draws_one_card_and_doubles_win_score(): void
    {
        $deck = $this->deckWith([
            ['rank' => '5', 'suit' => 'clubs'],
            ['rank' => '10', 'suit' => 'spades'],
            ['rank' => '6', 'suit' => 'diamonds'],
            ['rank' => '7', 'suit' => 'hearts'],
            ['rank' => '10', 'suit' => 'clubs'],
        ]);
        $hand = $this->makeHand($deck);

        $updated = app(BlackjackHandService::class)->applyAction($hand, 'player-1', 'double', 'double-once', 1);

        $this->assertSame('settled', $updated->status);
        $this->assertSame('win', $updated->result);
        $this->assertSame(2, $updated->score_multiplier);
        $this->assertSame(200, $updated->score_awarded);
        $this->assertCount(3, $updated->player_cards);
    }

    public function test_idempotent_action_retry_does_not_draw_an_extra_card(): void
    {
        $deck = $this->deckWith([
            ['rank' => '10', 'suit' => 'clubs'],
            ['rank' => '10', 'suit' => 'spades'],
            ['rank' => '6', 'suit' => 'diamonds'],
            ['rank' => '7', 'suit' => 'hearts'],
            ['rank' => '5', 'suit' => 'clubs'],
        ]);
        $hand = $this->makeHand($deck);
        $service = app(BlackjackHandService::class);

        $first = $service->applyAction($hand, 'player-1', 'hit', 'retry-key', 1);
        $retry = $service->applyAction($hand, 'player-1', 'hit', 'retry-key', 1);

        $this->assertSame($first->player_cards, $retry->player_cards);
        $this->assertDatabaseCount('blackjack_actions', 1);
    }

    public function test_stale_state_version_is_rejected(): void
    {
        $hand = $this->makeHand($this->deckWith([
            ['rank' => '10', 'suit' => 'clubs'],
            ['rank' => '9', 'suit' => 'spades'],
            ['rank' => '8', 'suit' => 'diamonds'],
            ['rank' => '7', 'suit' => 'hearts'],
        ]));

        $this->expectException(ValidationException::class);
        app(BlackjackHandService::class)->applyAction($hand, 'player-1', 'hit', 'stale-key', 2);
    }

    public function test_double_challenge_is_rejected_after_a_card_has_been_drawn(): void
    {
        $deck = $this->deckWith([
            ['rank' => '5', 'suit' => 'clubs'],
            ['rank' => '10', 'suit' => 'spades'],
            ['rank' => '6', 'suit' => 'diamonds'],
            ['rank' => '7', 'suit' => 'hearts'],
            ['rank' => '2', 'suit' => 'clubs'],
        ]);
        $hand = $this->makeHand($deck, [$deck[0], $deck[2], $deck[4]], [$deck[1], $deck[3]], 5);

        $this->expectException(ValidationException::class);
        app(BlackjackHandService::class)->applyAction($hand, 'player-1', 'double', 'late-double', 1);
    }

    public function test_player_cannot_act_on_another_players_hand(): void
    {
        $hand = $this->makeHand($this->deckWith([
            ['rank' => '10', 'suit' => 'clubs'],
            ['rank' => '9', 'suit' => 'spades'],
            ['rank' => '8', 'suit' => 'diamonds'],
            ['rank' => '7', 'suit' => 'hearts'],
        ]));

        $this->expectException(ModelNotFoundException::class);
        app(BlackjackHandService::class)->applyAction($hand, 'player-2', 'hit', 'foreign-key', 1);
    }

    private function makeHand(array $deck, ?array $playerCards = null, ?array $dealerCards = null, int $deckIndex = 4): BlackjackHand
    {
        return BlackjackHand::query()->create([
            'uuid' => (string) Str::uuid(),
            'player_id' => 'player-1',
            'status' => 'player_turn',
            'player_cards' => $playerCards ?? [$deck[0], $deck[2]],
            'dealer_cards' => $dealerCards ?? [$deck[1], $deck[3]],
            'deck' => $deck,
            'deck_commitment' => Deck::commitment($deck),
            'deck_index' => $deckIndex,
            'state_version' => 1,
            'score_multiplier' => 1,
        ]);
    }

    private function deckWith(array $prefix): array
    {
        $cards = $prefix;
        $used = [];

        foreach ($prefix as $card) {
            $used[$card['rank'].'-'.$card['suit']] = true;
        }

        foreach (['clubs', 'diamonds', 'hearts', 'spades'] as $suit) {
            foreach (['A', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K'] as $rank) {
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
