<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Gameply\VideoPoker\Domain\PokerDeck;
use Gameply\VideoPoker\Models\VideoPokerRound;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class VideoPokerRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_video_poker_api(): void
    {
        $this->getJson('/video-poker/rounds/current')->assertUnauthorized();
    }

    public function test_authenticated_player_can_load_video_poker_table(): void
    {
        $player = $this->createUser();

        $this->actingAs($player)
            ->get('/video-poker')
            ->assertOk()
            ->assertSee('VIDEO POKER')
            ->assertSee('Draw replacements');
    }

    public function test_disabled_module_exposes_no_game_routes(): void
    {
        config()->set('video-poker.enabled', false);
        $player = $this->createUser();

        $this->actingAs($player)
            ->get('/video-poker')
            ->assertNotFound();

        $this->actingAs($player)
            ->getJson('/video-poker/rounds/current')
            ->assertNotFound();

        $this->actingAs($player)
            ->postJson('/video-poker/rounds')
            ->assertNotFound();
    }

    public function test_new_round_hides_deck_and_future_cards(): void
    {
        $player = $this->createUser();

        $this->actingAs($player)
            ->postJson('/video-poker/rounds', ['player_id' => 'forged-player-id'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'hold_open')
            ->assertJsonCount(5, 'data.initial_cards')
            ->assertJsonPath('data.final_cards', null)
            ->assertJsonPath('data.revealed_deck', null);

        $this->assertDatabaseHas('video_poker_rounds', [
            'player_id' => (string) $player->id,
        ]);
        $this->assertDatabaseMissing('video_poker_rounds', [
            'player_id' => 'forged-player-id',
        ]);
    }

    public function test_player_cannot_read_another_players_round(): void
    {
        $owner = $this->createUser();
        $otherPlayer = $this->createUser([
            'username' => 'other-video-poker',
            'email' => 'other-video-poker@example.test',
        ]);
        $deck = PokerDeck::shuffled();
        $round = VideoPokerRound::query()->create([
            'uuid' => (string) Str::uuid(),
            'player_id' => (string) $owner->id,
            'status' => 'hold_open',
            'initial_cards' => array_slice($deck, 0, 5),
            'final_cards' => null,
            'held_positions' => [],
            'deck' => $deck,
            'deck_commitment' => PokerDeck::commitment($deck),
            'draw_index' => 5,
            'state_version' => 1,
        ]);

        $this->actingAs($otherPlayer)
            ->getJson('/video-poker/rounds/'.$round->id)
            ->assertNotFound();
    }

    public function test_draw_route_settles_hand_and_reveals_deck(): void
    {
        $player = $this->createUser();
        $roundResponse = $this->actingAs($player)
            ->postJson('/video-poker/rounds')
            ->assertCreated();
        $roundId = $roundResponse->json('data.id');

        $this->actingAs($player)
            ->postJson('/video-poker/rounds/'.$roundId.'/draw', [
                'held_positions' => [0, 1, 2, 3, 4],
                'idempotency_key' => 'route-draw-1',
                'state_version' => 1,
                'player_id' => 'forged-player-id',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'settled')
            ->assertJsonCount(5, 'data.final_cards')
            ->assertJsonCount(52, 'data.revealed_deck');

        $this->assertDatabaseHas('video_poker_rounds', [
            'id' => $roundId,
            'player_id' => (string) $player->id,
        ]);
    }


    public function test_player_can_discard_all_cards(): void
    {
        $player = $this->createUser();
        $roundResponse = $this->actingAs($player)
            ->postJson('/video-poker/rounds')
            ->assertCreated();
        $roundId = $roundResponse->json('data.id');

        $this->actingAs($player)
            ->postJson('/video-poker/rounds/'.$roundId.'/draw', [
                'held_positions' => [],
                'idempotency_key' => 'discard-all',
                'state_version' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'settled')
            ->assertJsonCount(5, 'data.final_cards');
    }

    private function createUser(array $overrides = []): User
    {
        return User::query()->create(array_merge([
            'username' => 'video-poker-player',
            'name' => 'Video Poker Player',
            'email' => 'video-poker@example.test',
            'password' => 'StrongPassword123',
            'status' => 'active',
        ], $overrides));
    }
}
