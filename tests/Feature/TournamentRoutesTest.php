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
        $user = User::query()->create([
            'username' => 'route-player',
            'name' => 'Route Player',
            'email' => 'route-player@example.test',
            'password' => 'a-long-test-password',
        ]);
        Gate::define('register-for-tournament', fn (User $subject, $tournament): bool => $subject->is($user));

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

    public function test_authorized_manager_can_create_a_tournament_through_http(): void
    {
        Gate::define('manage-tournaments', fn (User $user): bool => true);

        $user = User::query()->create([
            'username' => 'authorized-manager',
            'name' => 'Authorized Manager',
            'email' => 'authorized-manager@example.test',
            'password' => 'a-long-test-password',
        ]);

        $response = $this->actingAs($user)->postJson(route('tournament-management.tournaments.store'), [
            'title' => 'Authorized Route Cup',
            'minimum_participants' => 2,
        ]);

        $response->assertCreated()->assertJsonPath('data.status', 'draft');
    }

    public function test_authorized_operator_can_record_match_results_through_http(): void
    {
        Gate::define('record-tournament-results', fn (User $user, $match): bool => true);

        $user = User::query()->create([
            'username' => 'score-operator',
            'name' => 'Score Operator',
            'email' => 'score-operator@example.test',
            'password' => 'a-long-test-password',
        ]);

        $manager = app(TournamentManager::class);
        $tournament = $manager->create(['title' => 'HTTP Scoring Cup', 'minimum_participants' => 2]);
        $manager->openRegistration($tournament->id);
        $manager->registerParticipant($tournament->id, 'http-player-1', 'HTTP Player One');
        $manager->registerParticipant($tournament->id, 'http-player-2', 'HTTP Player Two');
        $manager->start($tournament->id);
        $rounds = $manager->generateSingleEliminationBracket($tournament->id);
        $match = $rounds[0]->matches[0];

        $response = $this->actingAs($user)->postJson(
            route('tournament-management.matches.result', $match),
            [
                'participant_one_score' => 3,
                'participant_two_score' => 1,
                'winner_participant_id' => $match->participant_one_id,
            ],
        );

        $response->assertOk()->assertJsonPath('data.status', 'completed');
    }
}
