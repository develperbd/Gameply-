<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Gameply\ClassicBlackjack\Domain\Deck;
use Gameply\ClassicBlackjack\Models\BlackjackHand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ClassicBlackjackRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_blackjack_api(): void
    {
        $this->getJson('/classic-blackjack/hands/current')->assertUnauthorized();
    }

    public function test_authenticated_player_can_load_the_custom_game_page(): void
    {
        $player = $this->createUser();

        $this->actingAs($player)
            ->get('/classic-blackjack')
            ->assertOk()
            ->assertSee('CLASSIC BLACKJACK')
            ->assertSee('Double challenge');
    }


    public function test_disabled_module_exposes_no_game_routes(): void
    {
        config()->set('classic-blackjack.enabled', false);
        $player = $this->createUser();

        $this->actingAs($player)
            ->get('/classic-blackjack')
            ->assertNotFound();
    }

    public function test_hand_response_hides_dealer_hole_card_and_deck_until_settlement(): void
    {
        $player = $this->createUser();
        $deck = $this->deckWith([
            ['rank' => '10', 'suit' => 'clubs'],
            ['rank' => '10', 'suit' => 'spades'],
            ['rank' => '8', 'suit' => 'diamonds'],
            ['rank' => '7', 'suit' => 'hearts'],
        ]);
        $hand = BlackjackHand::query()->create([
            'uuid' => (string) Str::uuid(),
            'player_id' => (string) $player->id,
            'status' => 'player_turn',
            'player_cards' => [$deck[0], $deck[2]],
            'dealer_cards' => [$deck[1], $deck[3]],
            'deck' => $deck,
            'deck_commitment' => Deck::commitment($deck),
            'deck_index' => 4,
            'state_version' => 1,
            'score_multiplier' => 1,
        ]);

        $this->actingAs($player)
            ->getJson('/classic-blackjack/hands/'.$hand->id)
            ->assertOk()
            ->assertJsonPath('data.dealer_hole_hidden', true)
            ->assertJsonCount(1, 'data.dealer_cards')
            ->assertJsonPath('data.revealed_deck', null);
    }

    public function test_player_cannot_read_another_players_hand(): void
    {
        $owner = $this->createUser();
        $otherPlayer = $this->createUser([
            'username' => 'other-player',
            'email' => 'other@example.test',
        ]);
        $deck = $this->deckWith([
            ['rank' => '10', 'suit' => 'clubs'],
            ['rank' => '10', 'suit' => 'spades'],
            ['rank' => '8', 'suit' => 'diamonds'],
            ['rank' => '7', 'suit' => 'hearts'],
        ]);
        $hand = BlackjackHand::query()->create([
            'uuid' => (string) Str::uuid(),
            'player_id' => (string) $owner->id,
            'status' => 'player_turn',
            'player_cards' => [$deck[0], $deck[2]],
            'dealer_cards' => [$deck[1], $deck[3]],
            'deck' => $deck,
            'deck_commitment' => Deck::commitment($deck),
            'deck_index' => 4,
            'state_version' => 1,
            'score_multiplier' => 1,
        ]);

        $this->actingAs($otherPlayer)
            ->getJson('/classic-blackjack/hands/'.$hand->id)
            ->assertNotFound();
    }

    public function test_hand_creation_ignores_client_supplied_player_id(): void
    {
        $player = $this->createUser();

        $this->actingAs($player)
            ->postJson('/classic-blackjack/hands', ['player_id' => 'forged-player-id'])
            ->assertCreated();

        $this->assertDatabaseHas('blackjack_hands', [
            'player_id' => (string) $player->id,
        ]);
        $this->assertDatabaseMissing('blackjack_hands', [
            'player_id' => 'forged-player-id',
        ]);
    }

    private function createUser(array $overrides = []): User
    {
        return User::query()->create(array_merge([
            'username' => 'blackjack-player',
            'name' => 'Blackjack Player',
            'email' => 'blackjack@example.test',
            'password' => 'StrongPassword123',
            'status' => 'active',
        ], $overrides));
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
