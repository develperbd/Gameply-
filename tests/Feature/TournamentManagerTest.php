<?php

namespace Tests\Feature;

use Gameply\TournamentManagement\Models\Tournament;
use Gameply\TournamentManagement\Services\TournamentManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
