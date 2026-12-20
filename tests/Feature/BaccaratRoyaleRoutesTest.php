<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Gameply\BaccaratRoyale\Domain\BaccaratShoe;
use Gameply\BaccaratRoyale\Models\BaccaratRound;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class BaccaratRoyaleRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_baccarat_api(): void
    {
        $this->getJson('/baccarat-royale/rounds/current')->assertUnauthorized();
    }

    public function test_authenticated_player_can_load_baccarat_table(): void
    {
        $player = $this->createUser();

        $this->actingAs($player)
            ->get('/baccarat-royale')
            ->assertOk()
            ->assertSee('BACCARAT ROYALE')
            ->assertSee('Player')
            ->assertSee('Banker')
            ->assertSee('44.62%');
    }

    public function test_disabled_module_exposes_no_game_routes(): void
    {
        config()->set('baccarat-royale.enabled', false);
        $player = $this->createUser();

        $this->actingAs($player)
            ->get('/baccarat-royale')
            ->assertNotFound();
    }

    public function test_open_round_does_not_expose_shoe_or_cards(): void
    {
        $player = $this->createUser();

        $this->actingAs($player)
            ->postJson('/baccarat-royale/rounds', ['player_id' => 'forged-player-id'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'prediction_open')
            ->assertJsonPath('data.revealed_shoe', null)
            ->assertJsonPath('data.player_cards', [])
            ->assertJsonPath('data.banker_cards', []);

        $this->assertDatabaseHas('baccarat_rounds', [
            'player_id' => (string) $player->id,
        ]);
        $this->assertDatabaseMissing('baccarat_rounds', [
            'player_id' => 'forged-player-id',
        ]);
    }

    public function test_player_cannot_read_another_players_round(): void
    {
        $owner = $this->createUser();
        $otherPlayer = $this->createUser([
            'username' => 'other-baccarat',
            'email' => 'other-baccarat@example.test',
        ]);
        $shoe = BaccaratShoe::shuffled();
        $round = BaccaratRound::query()->create([
            'uuid' => (string) Str::uuid(),
            'player_id' => (string) $owner->id,
            'status' => 'prediction_open',
            'player_cards' => [],
            'banker_cards' => [],
            'shoe' => $shoe,
            'shoe_commitment' => BaccaratShoe::commitment($shoe),
            'draw_index' => 0,
            'state_version' => 1,
        ]);

        $this->actingAs($otherPlayer)
            ->getJson('/baccarat-royale/rounds/'.$round->id)
            ->assertNotFound();
    }

    public function test_prediction_route_locks_prediction_and_settles_round(): void
    {
        $player = $this->createUser();

        $roundResponse = $this->actingAs($player)
            ->postJson('/baccarat-royale/rounds')
            ->assertCreated();

        $roundId = $roundResponse->json('data.id');

        $this->actingAs($player)
            ->postJson('/baccarat-royale/rounds/'.$roundId.'/prediction', [
                'prediction' => 'player',
                'idempotency_key' => 'route-prediction-1',
                'state_version' => 1,
                'player_id' => 'forged-player-id',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'settled')
            ->assertJsonPath('data.prediction', 'player')
            ->assertJsonStructure([
                'data' => [
                    'revealed_shoe',
                    'player_cards',
                    'banker_cards',
                    'player_total',
                    'banker_total',
                    'outcome',
                    'score_awarded',
                ],
            ]);

        $this->assertDatabaseHas('baccarat_rounds', [
            'id' => $roundId,
            'player_id' => (string) $player->id,
        ]);
    }

    private function createUser(array $overrides = []): User
    {
        return User::query()->create(array_merge([
            'username' => 'baccarat-player',
            'name' => 'Baccarat Player',
            'email' => 'baccarat@example.test',
            'password' => 'StrongPassword123',
            'status' => 'active',
        ], $overrides));
    }
}
