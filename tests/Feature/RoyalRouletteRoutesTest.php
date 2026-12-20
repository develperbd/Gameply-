<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Gameply\RoyalRoulette\Models\RouletteRound;
use Gameply\RoyalRoulette\Services\RouletteRoundService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

final class RoyalRouletteRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_player_interface_requires_authentication(): void
    {
        $this->getJson('/royal-roulette')->assertUnauthorized();
    }

    public function test_player_interface_renders_for_an_authenticated_user(): void
    {
        $user = $this->createUser('roulette-player');

        $this->actingAs($user)
            ->get('/royal-roulette')
            ->assertOk()
            ->assertSee('ROYAL ROULETTE');
    }

    public function test_only_a_user_with_the_management_ability_can_open_a_round(): void
    {
        $user = $this->createUser('roulette-player');

        $this->actingAs($user)
            ->postJson('/royal-roulette/rounds')
            ->assertForbidden();
    }

    public function test_authorized_manager_can_open_a_round_and_player_can_submit_once(): void
    {
        Gate::define('royal-roulette.manage', fn (User $user): bool => true);

        $manager = $this->createUser('roulette-manager');
        $player = $this->createUser('roulette-player');

        $this->actingAs($manager)
            ->postJson('/royal-roulette/rounds')
            ->assertCreated()
            ->assertJsonPath('data.status', 'open');

        $roundId = RouletteRound::query()->latest('id')->value('id');
        $this->assertDatabaseHas('royal_roulette_events', [
            'round_id' => $roundId,
            'event_type' => 'round.created',
            'actor_id' => (string) $manager->id,
        ]);

        $this->actingAs($player)
            ->postJson('/royal-roulette/rounds/'.$roundId.'/predictions', [
                'idempotency_key' => 'route-test-1',
                'selections' => [
                    ['type' => 'number', 'value' => 7],
                    ['type' => 'color', 'value' => 'red'],
                ],
            ])
            ->assertCreated();

        $this->actingAs($player)
            ->getJson('/royal-roulette/rounds/current')
            ->assertOk()
            ->assertJsonPath('data.prediction_submitted', true)
            ->assertJsonPath('data.prediction.selections.0.value', 7)
            ->assertJsonMissingPath('data.revealed_seed');

        $this->travel(61)->seconds();
        app(RouletteRoundService::class)->resolve(RouletteRound::query()->findOrFail($roundId));

        $this->actingAs($player)
            ->getJson('/royal-roulette/rounds/current')
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonStructure([
                'data' => [
                    'prediction' => [
                        'outcomes' => [
                            ['type', 'value', 'correct'],
                        ],
                    ],
                ],
            ]);
    }

    private function createUser(string $username): User
    {
        return User::query()->create([
            'username' => $username,
            'name' => ucfirst($username),
            'email' => $username.'@example.test',
            'password' => 'a-long-test-password',
        ]);
    }
}
