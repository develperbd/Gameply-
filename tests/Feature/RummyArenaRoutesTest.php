<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Gameply\RummyArena\Domain\RummyDeck;
use Gameply\RummyArena\Models\RummyArenaRound;
use Gameply\RummyArena\Services\RummyRoundService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class RummyArenaRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_rummy_arena_api(): void
    {
        $this->getJson('/rummy-arena/rounds/current')->assertUnauthorized();
    }

    public function test_authenticated_player_can_load_rummy_arena_table(): void
    {
        config()->set('rummy-arena.enabled', true);
        $this->assertNotNull($this->app['router']->getRoutes()->getByName('rummy-arena.index'));

        $this->actingAs($this->createUser())
            ->get('/rummy-arena')
            ->assertOk()
            ->assertSee('RUMMY ARENA')
            ->assertSee('Draw stock')
            ->assertSee('Draw discard');
    }

    public function test_disabled_module_hides_ui_and_api(): void
    {
        config()->set('rummy-arena.enabled', false);
        $player = $this->createUser();

        $this->actingAs($player)->get('/rummy-arena')->assertNotFound();
        $this->actingAs($player)->getJson('/rummy-arena/rounds/current')->assertNotFound();
        $this->actingAs($player)->postJson('/rummy-arena/rounds')->assertNotFound();
    }

    public function test_round_deals_thirteen_player_cards_and_hides_opponent_and_deck(): void
    {
        $player = $this->createUser();
        $response = $this->actingAs($player)->postJson('/rummy-arena/rounds')->assertCreated();

        $response->assertJsonPath('data.status', 'player_draw')
            ->assertJsonCount(13, 'data.player_hand')
            ->assertJsonPath('data.opponent_hand', null)
            ->assertJsonPath('data.revealed_deck', null)
            ->assertJsonPath('data.revealed_stock', null)
            ->assertJsonPath('data.nonce', null);

        $this->assertSame(80, $response->json('data.stock_count'));
        $this->assertSame(64, strlen($response->json('data.commitment')));
        $this->assertNotEmpty($response->json('data.wild_rank'));
        $this->assertCount(1, $response->json('data.discard_pile'));
    }

    public function test_player_cannot_open_a_second_round_while_one_is_active(): void
    {
        $player = $this->createUser();
        $this->actingAs($player)->postJson('/rummy-arena/rounds')->assertCreated();

        $this->actingAs($player)
            ->postJson('/rummy-arena/rounds')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('round');

        $this->assertDatabaseCount('rummy_arena_rounds', 1);
    }

    public function test_draw_is_idempotent_and_moves_player_to_discard_state(): void
    {
        $player = $this->createUser();
        $roundId = $this->actingAs($player)->postJson('/rummy-arena/rounds')->assertCreated()->json('data.id');
        $payload = [
            'source' => 'stock',
            'idempotency_key' => 'rummy-draw-once',
            'state_version' => 1,
        ];

        $first = $this->actingAs($player)->postJson('/rummy-arena/rounds/'.$roundId.'/draw', $payload)->assertOk();
        $retry = $this->actingAs($player)->postJson('/rummy-arena/rounds/'.$roundId.'/draw', $payload)->assertOk();

        $this->assertSame('player_discard', $first->json('data.status'));
        $this->assertCount(14, $first->json('data.player_hand'));
        $this->assertSame($first->json('data.player_hand'), $retry->json('data.player_hand'));
        $this->assertDatabaseCount('rummy_arena_moves', 1);
        $storedMove = DB::table('rummy_arena_moves')->first();
        $drawnCardId = $first->json('data.drawn_card_id');
        $this->assertIsString($storedMove->card_id);
        $this->assertNotSame($drawnCardId, $storedMove->card_id);
    }

    public function test_stale_state_version_is_rejected_without_mutating_the_round(): void
    {
        $player = $this->createUser();
        $roundId = $this->actingAs($player)->postJson('/rummy-arena/rounds')->assertCreated()->json('data.id');

        $this->actingAs($player)->postJson('/rummy-arena/rounds/'.$roundId.'/draw', [
            'source' => 'stock',
            'idempotency_key' => 'stale-rummy-draw',
            'state_version' => 2,
        ])->assertUnprocessable()->assertJsonValidationErrors('state_version');

        $this->assertDatabaseCount('rummy_arena_moves', 0);
        $this->assertDatabaseHas('rummy_arena_rounds', [
            'id' => $roundId,
            'status' => 'player_draw',
            'state_version' => 1,
        ]);
    }

    public function test_empty_stock_rebuilds_from_discard_cards_without_losing_the_top_card(): void
    {
        $player = $this->createUser();
        $created = $this->actingAs($player)->postJson('/rummy-arena/rounds')->assertCreated();
        $roundId = $created->json('data.id');
        $round = RummyArenaRound::query()->findOrFail($roundId);
        $recycledCards = array_slice($round->stock, 0, 5);

        $round->forceFill([
            'stock' => [],
            'discard_pile' => $recycledCards,
        ])->save();

        $response = $this->actingAs($player)->postJson('/rummy-arena/rounds/'.$roundId.'/draw', [
            'source' => 'stock',
            'idempotency_key' => 'rummy-reshuffle-draw',
            'state_version' => 1,
        ])->assertOk();

        $this->assertSame('player_discard', $response->json('data.status'));
        $this->assertCount(14, $response->json('data.player_hand'));
        $this->assertSame(3, $response->json('data.stock_count'));
        $this->assertSame($recycledCards[4]['id'], $response->json('data.discard_pile.0.id'));
        $this->assertContains(
            $response->json('data.drawn_card_id'),
            array_column(array_slice($recycledCards, 0, 4), 'id'),
        );
    }

    public function test_round_resolves_as_draw_when_empty_stock_has_only_one_discard_card(): void
    {
        $player = $this->createUser();
        $created = $this->actingAs($player)->postJson('/rummy-arena/rounds')->assertCreated();
        $roundId = $created->json('data.id');
        $round = RummyArenaRound::query()->findOrFail($roundId);
        $round->forceFill(['stock' => []])->save();

        $response = $this->actingAs($player)->postJson('/rummy-arena/rounds/'.$roundId.'/draw', [
            'source' => 'stock',
            'idempotency_key' => 'rummy-empty-stock-draw',
            'state_version' => 1,
        ])->assertOk()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonPath('data.winner', 'draw')
            ->assertJsonPath('data.score_awarded', 20)
            ->assertJsonCount(13, 'data.player_hand')
            ->assertJsonCount(13, 'data.opponent_hand');

        $this->assertSame(64, strlen($response->json('data.nonce')));
        $this->assertDatabaseCount('rummy_arena_moves', 0);
    }

    public function test_player_cannot_immediately_discard_card_taken_from_open_discard(): void
    {
        $player = $this->createUser();
        $created = $this->actingAs($player)->postJson('/rummy-arena/rounds')->assertCreated();
        $roundId = $created->json('data.id');
        $topCardId = $created->json('data.discard_pile.0.id');

        $drawn = $this->actingAs($player)->postJson('/rummy-arena/rounds/'.$roundId.'/draw', [
            'source' => 'discard',
            'idempotency_key' => 'rummy-draw-discard',
            'state_version' => 1,
        ])->assertOk();

        $this->assertSame($topCardId, $drawn->json('data.drawn_card_id'));

        $this->actingAs($player)->postJson('/rummy-arena/rounds/'.$roundId.'/discard', [
            'card_id' => $topCardId,
            'declare' => false,
            'idempotency_key' => 'rummy-discard-protected',
            'state_version' => 2,
        ])->assertUnprocessable()->assertJsonValidationErrors('card_id');
    }

    public function test_player_discard_completes_opponent_turn_without_revealing_opponent_hand(): void
    {
        $player = $this->createUser();
        $created = $this->actingAs($player)->postJson('/rummy-arena/rounds')->assertCreated();
        $roundId = $created->json('data.id');

        $drawn = $this->actingAs($player)->postJson('/rummy-arena/rounds/'.$roundId.'/draw', [
            'source' => 'stock',
            'idempotency_key' => 'rummy-turn-draw',
            'state_version' => 1,
        ])->assertOk();

        $cardId = $drawn->json('data.player_hand.0.id');
        $resolved = $this->actingAs($player)->postJson('/rummy-arena/rounds/'.$roundId.'/discard', [
            'card_id' => $cardId,
            'declare' => false,
            'idempotency_key' => 'rummy-turn-discard',
            'state_version' => 2,
            'opponent_hand' => [],
            'winner' => 'player',
            'score_awarded' => 999999,
            'player_id' => 'forged-player',
        ])->assertOk();

        $this->assertContains($resolved->json('data.status'), ['player_draw', 'resolved']);
        $this->assertCount(13, $resolved->json('data.player_hand'));

        if ($resolved->json('data.status') === 'player_draw') {
            $this->assertNull($resolved->json('data.opponent_hand'));
            $this->assertGreaterThanOrEqual(1, $resolved->json('data.turn_count'));
        }
    }

    public function test_valid_declaration_resolves_player_win_and_reveals_verification_data(): void
    {
        $player = $this->createUser();
        $roundId = $this->actingAs($player)->postJson('/rummy-arena/rounds')->assertCreated()->json('data.id');
        $round = RummyArenaRound::query()->findOrFail($roundId);
        $available = RummyDeck::shuffled();

        $takeCard = static function (string $rank, string $suit) use (&$available): array {
            foreach ($available as $index => $card) {
                if ($card['kind'] === 'card' && $card['rank'] === $rank && $card['suit'] === $suit) {
                    array_splice($available, $index, 1);

                    return $card;
                }
            }

            throw new \RuntimeException('Required test card is missing.');
        };
        $takeJoker = static function () use (&$available): array {
            foreach ($available as $index => $card) {
                if ($card['kind'] === 'joker') {
                    array_splice($available, $index, 1);

                    return $card;
                }
            }

            throw new \RuntimeException('Required test joker is missing.');
        };

        $wildIndicator = $takeCard('Q', 'spades');
        $playerInitialHand = [
            $takeCard('3', 'clubs'),
            $takeCard('4', 'clubs'),
            $takeCard('5', 'clubs'),
            $takeCard('6', 'hearts'),
            $takeCard('7', 'hearts'),
            $takeJoker(),
            $takeCard('9', 'clubs'),
            $takeCard('9', 'diamonds'),
            $takeCard('9', 'hearts'),
            $takeCard('J', 'clubs'),
            $takeCard('J', 'diamonds'),
            $takeCard('J', 'hearts'),
            $takeCard('J', 'spades'),
        ];
        $opponentHand = array_splice($available, 0, 13);
        $initialDiscard = array_shift($available);
        $stock = array_values($available);
        $extra = $stock[array_key_last($stock)];
        $fullDeck = [...$playerInitialHand, ...$opponentHand, $wildIndicator, $initialDiscard, ...$stock];

        $round->forceFill([
            'player_hand' => $playerInitialHand,
            'opponent_hand' => $opponentHand,
            'deck' => $fullDeck,
            'stock' => $stock,
            'discard_pile' => [$initialDiscard],
            'wild_indicator' => $wildIndicator,
            'wild_rank' => 'Q',
            'initial_discard_id' => $initialDiscard['id'],
            'commitment' => RummyDeck::commitment($round->uuid, $round->nonce, $fullDeck, $wildIndicator, $initialDiscard),
            'status' => 'player_draw',
            'draw_source' => null,
            'drawn_card_id' => null,
            'state_version' => 1,
        ])->save();

        $drawn = $this->actingAs($player)->postJson('/rummy-arena/rounds/'.$roundId.'/draw', [
            'source' => 'stock',
            'idempotency_key' => 'valid-rummy-draw',
            'state_version' => 1,
        ])->assertOk();

        $this->assertSame($extra['id'], $drawn->json('data.drawn_card_id'));

        $resolved = $this->actingAs($player)->postJson('/rummy-arena/rounds/'.$roundId.'/discard', [
            'card_id' => $extra['id'],
            'declare' => true,
            'idempotency_key' => 'valid-rummy-declaration',
            'state_version' => 2,
        ])->assertOk()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonPath('data.winner', 'player')
            ->assertJsonPath('data.score_awarded', 100)
            ->assertJsonCount(13, 'data.player_hand')
            ->assertJsonCount(13, 'data.opponent_hand')
            ->assertJsonCount(108, 'data.revealed_deck')
            ->assertJsonCount(79, 'data.revealed_stock')
            ->assertJsonCount(2, 'data.move_history');

        $this->assertSame(64, strlen($resolved->json('data.nonce')));
        $this->assertSame($extra['id'], $resolved->json('data.move_history.0.card_id'));
        $this->assertSame($extra['id'], $resolved->json('data.move_history.1.card_id'));
    }

    public function test_invalid_declaration_rolls_back_discard_and_preserves_player_hand(): void
    {
        $player = $this->createUser();
        $roundId = $this->actingAs($player)->postJson('/rummy-arena/rounds')->assertCreated()->json('data.id');
        $round = RummyArenaRound::query()->findOrFail($roundId);
        $fullDeck = RummyDeck::shuffled();
        $available = $fullDeck;

        $takeCard = static function (string $rank, string $suit) use (&$available): array {
            foreach ($available as $index => $card) {
                if ($card['kind'] === 'card' && $card['rank'] === $rank && $card['suit'] === $suit) {
                    array_splice($available, $index, 1);

                    return $card;
                }
            }

            throw new \RuntimeException('Required test card is missing.');
        };

        $wildIndicator = $takeCard('Q', 'spades');
        $initialDiscard = array_shift($available);
        $hand = [];

        foreach (['2', '5', '8'] as $rank) {
            foreach (['clubs', 'diamonds', 'hearts', 'spades'] as $suit) {
                $hand[] = $takeCard($rank, $suit);
            }
        }
        $hand[] = $takeCard('10', 'spades');
        $extra = array_shift($available);
        $hand[] = $extra;
        $opponentHand = array_splice($available, 0, 13);

        $round->forceFill([
            'player_hand' => $hand,
            'opponent_hand' => $opponentHand,
            'deck' => $fullDeck,
            'stock' => array_values($available),
            'discard_pile' => [$initialDiscard],
            'wild_indicator' => $wildIndicator,
            'wild_rank' => 'Q',
            'initial_discard_id' => $initialDiscard['id'],
            'commitment' => RummyDeck::commitment($round->uuid, $round->nonce, $fullDeck, $wildIndicator, $initialDiscard),
            'status' => 'player_discard',
            'draw_source' => 'stock',
            'drawn_card_id' => $extra['id'],
            'state_version' => 2,
        ])->save();

        $this->actingAs($player)->postJson('/rummy-arena/rounds/'.$roundId.'/discard', [
            'card_id' => $extra['id'],
            'declare' => true,
            'idempotency_key' => 'invalid-rummy-declaration',
            'state_version' => 2,
        ])->assertUnprocessable()->assertJsonValidationErrors('declaration');

        $unchanged = RummyArenaRound::query()->findOrFail($roundId);
        $this->assertSame('player_discard', $unchanged->status);
        $this->assertSame(2, $unchanged->state_version);
        $this->assertCount(14, $unchanged->player_hand);
        $this->assertDatabaseCount('rummy_arena_moves', 0);
    }

    public function test_hands_deck_stock_nonce_and_bot_seed_are_encrypted_at_rest(): void
    {
        $player = $this->createUser();
        $roundId = $this->actingAs($player)->postJson('/rummy-arena/rounds')->assertCreated()->json('data.id');
        $stored = DB::table('rummy_arena_rounds')->where('id', $roundId)->first();

        foreach (['player_hand', 'opponent_hand', 'deck', 'stock', 'discard_pile', 'nonce', 'bot_seed'] as $column) {
            $this->assertIsString($stored->{$column});
        }

        $this->assertStringNotContainsString('"rank"', $stored->opponent_hand);
        $event = DB::table('rummy_arena_events')->where('round_id', $roundId)->first();
        $this->assertStringNotContainsString('bot_seed', (string) $event->metadata);
        $this->assertStringNotContainsString('nonce', (string) $event->metadata);
    }

    public function test_foreign_player_cannot_read_or_move_another_players_round(): void
    {
        $owner = $this->createUser();
        $other = User::query()->create([
            'username' => 'rummy-arena-other',
            'name' => 'Other Player',
            'email' => 'rummy-arena-other@example.test',
            'password' => 'StrongPassword123',
            'status' => 'active',
        ]);

        $roundId = $this->actingAs($owner)->postJson('/rummy-arena/rounds')->assertCreated()->json('data.id');

        $this->actingAs($other)->getJson('/rummy-arena/rounds/'.$roundId)->assertNotFound();
        $this->actingAs($other)->postJson('/rummy-arena/rounds/'.$roundId.'/draw', [
            'source' => 'stock',
            'idempotency_key' => 'foreign-rummy-draw',
            'state_version' => 1,
        ])->assertNotFound();
    }

    public function test_hourly_round_quota_is_enforced_by_round_service(): void
    {
        config()->set('rummy-arena.max_rounds_per_hour', 1);
        $player = $this->createUser();
        $service = app(RummyRoundService::class);
        $service->createRound((string) $player->getAuthIdentifier());

        $this->expectException(ValidationException::class);
        $service->createRound((string) $player->getAuthIdentifier());
    }

    private function createUser(): User
    {
        return User::query()->create([
            'username' => 'rummy-arena-player',
            'name' => 'Rummy Arena Player',
            'email' => 'rummy-arena-player@example.test',
            'password' => 'StrongPassword123',
            'status' => 'active',
        ]);
    }
}
