<?php

declare(strict_types=1);

namespace Gameply\VideoPoker\Tests\Feature;

use Gameply\VideoPoker\Domain\PokerDeck;
use Gameply\VideoPoker\Models\VideoPokerRound;
use Gameply\VideoPoker\Services\VideoPokerRoundService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class VideoPokerRoundServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_round_deals_five_cards_and_commits_encrypted_deck(): void
    {
        $round = app(VideoPokerRoundService::class)->createRound('player-1');

        $this->assertSame('hold_open', $round->status);
        $this->assertCount(5, $round->initial_cards);
        $this->assertCount(52, $round->deck);
        $this->assertSame(64, strlen($round->deck_commitment));
        $this->assertArrayNotHasKey('deck', $round->toArray());
        $this->assertDatabaseHas('video_poker_events', [
            'round_id' => $round->id,
            'event_type' => 'round.created',
        ]);
        $this->assertDatabaseHas('video_poker_player_locks', [
            'player_id' => 'player-1',
        ]);
    }

    public function test_holding_one_jack_and_drawing_four_jacks_settles_four_of_a_kind(): void
    {
        $deck = $this->deckWith([
            ['rank' => 'J', 'suit' => 'clubs'],
            ['rank' => '3', 'suit' => 'spades'],
            ['rank' => '7', 'suit' => 'hearts'],
            ['rank' => '9', 'suit' => 'diamonds'],
            ['rank' => '2', 'suit' => 'clubs'],
            ['rank' => 'J', 'suit' => 'diamonds'],
            ['rank' => 'J', 'suit' => 'hearts'],
            ['rank' => 'J', 'suit' => 'spades'],
            ['rank' => '5', 'suit' => 'diamonds'],
        ]);
        $round = $this->makeRound($deck);

        $settled = app(VideoPokerRoundService::class)->draw($round, 'player-1', [0], 'hold-one-jack', 1);

        $this->assertSame('settled', $settled->status);
        $this->assertSame('four_of_a_kind', $settled->hand_category);
        $this->assertSame(250, $settled->score_awarded);
        $this->assertSame([0], $settled->held_positions);
        $this->assertCount(5, $settled->final_cards);
        $this->assertSame(9, $settled->draw_index);
    }

    public function test_holding_all_five_cards_draws_no_replacements(): void
    {
        $deck = $this->deckWith([
            ['rank' => 'A', 'suit' => 'clubs'],
            ['rank' => 'K', 'suit' => 'clubs'],
            ['rank' => 'Q', 'suit' => 'clubs'],
            ['rank' => 'J', 'suit' => 'clubs'],
            ['rank' => '10', 'suit' => 'clubs'],
        ]);
        $round = $this->makeRound($deck);

        $settled = app(VideoPokerRoundService::class)->draw($round, 'player-1', [0, 1, 2, 3, 4], 'hold-all', 1);

        $this->assertSame('royal_flush', $settled->hand_category);
        $this->assertSame(800, $settled->score_awarded);
        $this->assertSame(5, $settled->draw_index);
        $this->assertSame($round->initial_cards, $settled->final_cards);
    }


    public function test_holding_no_cards_draws_five_replacements(): void
    {
        $deck = $this->deckWith([
            ['rank' => '2', 'suit' => 'clubs'],
            ['rank' => '4', 'suit' => 'spades'],
            ['rank' => '6', 'suit' => 'hearts'],
            ['rank' => '8', 'suit' => 'diamonds'],
            ['rank' => '10', 'suit' => 'clubs'],
        ]);
        $round = $this->makeRound($deck);

        $settled = app(VideoPokerRoundService::class)->draw($round, 'player-1', [], 'hold-none', 1);

        $this->assertSame(10, $settled->draw_index);
        $this->assertSame(array_slice($deck, 5, 5), $settled->final_cards);
        $this->assertSame([], $settled->held_positions);
    }

    public function test_duplicate_hold_positions_are_rejected(): void
    {
        $round = $this->makeRound($this->deckWith([]));

        $this->expectException(ValidationException::class);
        app(VideoPokerRoundService::class)->draw($round, 'player-1', [1, 1], 'duplicate-hold', 1);
    }

    public function test_idempotent_draw_retry_does_not_draw_extra_cards(): void
    {
        $deck = $this->deckWith([
            ['rank' => 'J', 'suit' => 'clubs'],
            ['rank' => '3', 'suit' => 'spades'],
            ['rank' => '7', 'suit' => 'hearts'],
            ['rank' => '9', 'suit' => 'diamonds'],
            ['rank' => '2', 'suit' => 'clubs'],
            ['rank' => 'J', 'suit' => 'diamonds'],
            ['rank' => 'J', 'suit' => 'hearts'],
            ['rank' => 'J', 'suit' => 'spades'],
            ['rank' => '5', 'suit' => 'diamonds'],
        ]);
        $round = $this->makeRound($deck);
        $service = app(VideoPokerRoundService::class);

        $first = $service->draw($round, 'player-1', [0], 'same-draw-key', 1);
        $retry = $service->draw($round, 'player-1', [0], 'same-draw-key', 1);

        $this->assertSame($first->final_cards, $retry->final_cards);
        $this->assertDatabaseCount('video_poker_actions', 1);
    }

    public function test_stale_state_version_is_rejected(): void
    {
        $round = $this->makeRound($this->deckWith([]));

        $this->expectException(ValidationException::class);
        app(VideoPokerRoundService::class)->draw($round, 'player-1', [], 'stale-draw', 2);
    }

    public function test_player_cannot_draw_on_another_players_round(): void
    {
        $round = $this->makeRound($this->deckWith([]));

        $this->expectException(ModelNotFoundException::class);
        app(VideoPokerRoundService::class)->draw($round, 'player-2', [], 'foreign-draw', 1);
    }

    public function test_round_creation_is_limited_per_player_per_hour(): void
    {
        config()->set('video-poker.max_rounds_per_hour', 1);
        $service = app(VideoPokerRoundService::class);
        $round = $this->makeRound($this->deckWith([]));
        $round->forceFill(['status' => 'settled'])->save();

        $this->expectException(ValidationException::class);
        $service->createRound('player-1');
    }

    public function test_player_cannot_open_another_round_before_drawing(): void
    {
        $this->makeRound($this->deckWith([]));

        $this->expectException(ValidationException::class);
        app(VideoPokerRoundService::class)->createRound('player-1');
    }

    private function makeRound(array $deck): VideoPokerRound
    {
        return VideoPokerRound::query()->create([
            'uuid' => (string) Str::uuid(),
            'player_id' => 'player-1',
            'status' => 'hold_open',
            'initial_cards' => array_slice($deck, 0, 5),
            'final_cards' => null,
            'held_positions' => [],
            'deck' => $deck,
            'deck_commitment' => PokerDeck::commitment($deck),
            'draw_index' => 5,
            'state_version' => 1,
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
