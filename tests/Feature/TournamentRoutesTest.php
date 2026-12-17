<?php

namespace Tests\Feature;

use App\Models\User;
use Gameply\TournamentManagement\Services\TournamentManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class TournamentRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_management_route_requires_the_host_application_gate_ability(): void
    {
        $user = User::query()->create([
            'username' => 'route-manager',
            'name' => 'Route Manager',
            'email' => 'route-manager@example.test',
            'password' => 'a-long-test-password',
        ]);

        $response = $this->actingAs($user)->postJson(route('tournament-management.tournaments.store'), [
            'title' => 'Route Protected Cup',
            'minimum_participants' => 2,
        ]);

        $response->assertForbidden();
    }

    public function test_authenticated_player_can_register_only_after_host_gate_authorization(): void
    {
        Gate::define('register-for-tournament', fn (User $user, $tournament): bool => $user->id === 1);

        $user = User::query()->create([
            'username' => 'route-player',
            'name' => 'Route Player',
            'email' => 'route-player@example.test',
            'password' => 'a-long-test-password',
        ]);
        $manager = app(TournamentManager::class);
        $tournament = $manager->create(['title' => 'Route Registration Cup']);
        $manager->openRegistration($tournament->id);

        $response = $this->actingAs($user)->postJson(
            route('tournament-management.tournaments.registrations.store', $tournament),
        );

        $response->assertCreated();
        $this->assertDatabaseHas('gameply_tournament_participants', [
            'tournament_id' => $tournament->id,
            'participant_ref' => (string) $user->id,
        ]);
    }

}
