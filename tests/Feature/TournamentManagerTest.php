<?php

namespace Tests\Feature;

use App\Models\User;
use Gameply\TournamentManagement\Services\TournamentManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use RuntimeException;
use Tests\TestCase;

class TournamentManagerTest extends TestCase
{

    use RefreshDatabase;

    public function test_it_creates_and_runs_a_tournament_lifecycle(): void
    {
        $manager = app(TournamentManager::class);
        $tournament = $manager->create([
            'title' => 'Weekend Chess Cup',
            'max_participants' => 8,
            'minimum_participants' => 2,
        ]);

        $this->assertSame('draft', $tournament->status);
        $manager->openRegistration($tournament->id);

        $manager->registerParticipant($tournament->id, 'player-1001', 'Player One');
        $manager->registerParticipant($tournament->id, 'player-1002', 'Player Two');

        $started = $manager->start($tournament->id);
        $this->assertSame('in_progress', $started->status);

        $completed = $manager->complete($tournament->id);
        $this->assertSame('completed', $completed->status);
        $this->assertSame(2, $completed->participants()->count());
    }

    public function test_it_rejects_starting_below_the_minimum_participant_count(): void
    {
        $manager = app(TournamentManager::class);
        $tournament = $manager->create(['title' => 'Minimum Players Cup']);
        $manager->openRegistration($tournament->id);
        $manager->registerParticipant($tournament->id, 'player-1', 'Player One');

        $this->expectException(RuntimeException::class);
        $manager->start($tournament->id);
    }

    public function test_it_enforces_participant_capacity(): void
    {
        $manager = app(TournamentManager::class);
        $tournament = $manager->create([
            'title' => 'Two Player Cup',
            'max_participants' => 2,
        ]);
        $manager->openRegistration($tournament->id);
        $manager->registerParticipant($tournament->id, 'player-1', 'Player One');
        $manager->registerParticipant($tournament->id, 'player-2', 'Player Two');

        $this->expectException(RuntimeException::class);
        $manager->registerParticipant($tournament->id, 'player-3', 'Player Three');
    }

    public function test_registration_is_closed_after_tournament_cancellation(): void
    {
        $manager = app(TournamentManager::class);
        $tournament = $manager->create(['title' => 'Cancelled Cup']);
        $manager->openRegistration($tournament->id);
        $manager->cancel($tournament->id);

        $this->expectException(RuntimeException::class);
        $manager->registerParticipant($tournament->id, 'player-1', 'Player One');
    }

    public function test_duplicate_registration_is_not_accepted_twice(): void
    {
        $manager = app(TournamentManager::class);
        $tournament = $manager->create(['title' => 'Unique Player Cup']);
        $manager->openRegistration($tournament->id);
        $manager->registerParticipant($tournament->id, 'player-1', 'Player One');

        $first = $tournament->participants()->firstOrFail();
        $duplicate = $manager->registerParticipant($tournament->id, 'player-1', 'Player One');

        $this->assertSame($first->id, $duplicate->id);
        $this->assertSame(1, $tournament->participants()->count());
    }

    public function test_single_elimination_bracket_advances_winners_to_the_final(): void
    {
        $manager = app(TournamentManager::class);
        $tournament = $manager->create(['title' => 'Four Player Bracket', 'minimum_participants' => 4]);
        $manager->openRegistration($tournament->id);

        foreach (range(1, 4) as $number) {
            $manager->registerParticipant($tournament->id, 'bracket-player-'.$number, 'Bracket Player '.$number);
        }

        $manager->start($tournament->id);
        $rounds = $manager->generateSingleEliminationBracket($tournament->id);
        $this->assertCount(2, $rounds);
        $this->assertCount(2, $rounds[0]->matches);
        $this->assertCount(1, $rounds[1]->matches);

        $first = $rounds[0]->matches[0];
        $second = $rounds[0]->matches[1];
        $firstWinner = $first->participant_one_id;
        $secondWinner = $second->participant_two_id;
        $manager->recordMatchResult($first->id, 2, 0, $firstWinner);
        $manager->recordMatchResult($second->id, 0, 3, $secondWinner);

        $final = $rounds[1]->matches[0]->fresh();
        $this->assertSame($firstWinner, $final->participant_one_id);
        $this->assertSame($secondWinner, $final->participant_two_id);
        $this->assertSame('pending', $final->status);
    }

    public function test_single_elimination_bracket_assigns_automatic_byes(): void
    {
        $manager = app(TournamentManager::class);
        $tournament = $manager->create(['title' => 'Three Player Bracket', 'minimum_participants' => 3]);
        $manager->openRegistration($tournament->id);

        foreach (range(1, 3) as $number) {
            $manager->registerParticipant($tournament->id, 'bye-player-'.$number, 'Bye Player '.$number);
        }

        $manager->start($tournament->id);
        $rounds = $manager->generateSingleEliminationBracket($tournament->id);

        $this->assertSame('completed', $rounds[0]->matches[1]->status);
        $this->assertNotNull($rounds[0]->matches[1]->winner_participant_id);
        $this->assertSame('pending', $rounds[1]->matches[0]->status);
        $this->assertNotNull($rounds[1]->matches[0]->participant_two_id);
    }

    public function test_bracket_cannot_be_generated_twice(): void
    {
        $manager = app(TournamentManager::class);
        $tournament = $manager->create(['title' => 'One Bracket Only', 'minimum_participants' => 2]);
        $manager->openRegistration($tournament->id);
        $manager->registerParticipant($tournament->id, 'once-1', 'Once One');
        $manager->registerParticipant($tournament->id, 'once-2', 'Once Two');
        $manager->start($tournament->id);
        $manager->generateSingleEliminationBracket($tournament->id);

        $this->expectException(RuntimeException::class);
        $manager->generateSingleEliminationBracket($tournament->id);
    }

    public function test_match_result_rejects_a_declared_winner_that_disagrees_with_scores(): void
    {
        $manager = app(TournamentManager::class);
        $tournament = $manager->create(['title' => 'Score Validation Cup', 'minimum_participants' => 2]);
        $manager->openRegistration($tournament->id);
        $manager->registerParticipant($tournament->id, 'score-1', 'Score One');
        $manager->registerParticipant($tournament->id, 'score-2', 'Score Two');
        $manager->start($tournament->id);
        $rounds = $manager->generateSingleEliminationBracket($tournament->id);
        $match = $rounds[0]->matches[0];

        $this->expectException(RuntimeException::class);
        $manager->recordMatchResult($match->id, 5, 1, $match->participant_two_id);
    }

    public function test_tournament_cannot_complete_while_bracket_matches_are_pending(): void
    {
        $manager = app(TournamentManager::class);
        $tournament = $manager->create(['title' => 'Incomplete Cup', 'minimum_participants' => 2]);
        $manager->openRegistration($tournament->id);
        $manager->registerParticipant($tournament->id, 'pending-1', 'Pending One');
        $manager->registerParticipant($tournament->id, 'pending-2', 'Pending Two');
        $manager->start($tournament->id);
        $manager->generateSingleEliminationBracket($tournament->id);

        $this->expectException(RuntimeException::class);
        $manager->complete($tournament->id);
    }

    public function test_match_results_are_rejected_after_tournament_cancellation(): void
    {
        $manager = app(TournamentManager::class);
        $tournament = $manager->create(['title' => 'Cancelled Match Cup', 'minimum_participants' => 2]);
        $manager->openRegistration($tournament->id);
        $manager->registerParticipant($tournament->id, 'cancelled-1', 'Cancelled One');
        $manager->registerParticipant($tournament->id, 'cancelled-2', 'Cancelled Two');
        $manager->start($tournament->id);
        $rounds = $manager->generateSingleEliminationBracket($tournament->id);
        $match = $rounds[0]->matches[0];
        $manager->cancel($tournament->id);

        $this->expectException(RuntimeException::class);
        $manager->recordMatchResult($match->id, 2, 0, $match->participant_one_id);
    }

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
