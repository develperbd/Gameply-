<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Gameply\SolitaireClassic\Models\SolitaireGame;
use Gameply\SolitaireClassic\Services\SolitaireGameService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class SolitaireClassicGameServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_game_response_hides_stock_and_face_down_tableau_identities(): void
    {
        $user = User::query()->create([
            'username' => 'solitaire-player',
            'name' => 'Solitaire Player',
            'email' => 'solitaire-player@example.test',
            'password' => 'password',
            'status' => 'active',
        ]);
        app(SolitaireGameService::class)->createGame((string) $user->getAuthIdentifier(), 'draw-one');

        $response = $this->actingAs($user)->getJson('/solitaire-classic/games/current');

        $response->assertOk();
        $payload = $response->json('data');
        self::assertArrayNotHasKey('stock', $payload['state']);
        self::assertNull($payload['revealed_deck']);
        self::assertNull($payload['nonce']);

        $tableau = $payload['state']['tableau'];
        $hidden = collect($tableau)->flatten(1)->filter(static fn (array $card): bool => $card['face_up'] === false);

        self::assertNotEmpty($hidden);
        $hidden->each(static fn (array $card) => self::assertSame(['face_up'], array_keys($card)));
    }

    public function test_new_game_persists_encrypted_state_and_initial_snapshot(): void
    {
        $game = app(SolitaireGameService::class)->createGame('player-100', 'draw-one');

        self::assertSame('active', $game->status);
        self::assertSame('draw-one', $game->draw_mode);
        self::assertFalse($game->allow_foundation_return);
        self::assertCount(52, $game->deck);
        self::assertCount(24, $game->state['stock']);
        self::assertCount(7, $game->state['tableau']);
        self::assertSame(64, strlen($game->commitment));
        self::assertSame(1, $game->snapshot_sequence);
        self::assertDatabaseHas('solitaire_classic_snapshots', [
            'game_id' => $game->getKey(),
            'sequence' => 1,
        ]);
    }

    public function test_draw_action_is_versioned_and_can_be_undone_without_card_loss(): void
    {
        $service = app(SolitaireGameService::class);
        $game = $service->createGame('player-101', 'draw-one');

        $drawn = $service->act($game, 'player-101', 'draw', [], 'draw-action-1', 1);

        self::assertCount(23, $drawn->state['stock']);
        self::assertCount(1, $drawn->state['waste']);
        self::assertSame(2, $drawn->state_version);
        self::assertSame(1, $drawn->moves_count);

        $undone = $service->undo($drawn, 'player-101', 'undo-action-1', 2);

        self::assertCount(24, $undone->state['stock']);
        self::assertSame([], $undone->state['waste']);
        self::assertSame(3, $undone->state_version);
        self::assertSame(0, $undone->moves_count);
        self::assertSame('active', $undone->status);
    }

    public function test_idempotent_retry_returns_the_original_transition_state(): void
    {
        $service = app(SolitaireGameService::class);
        $game = $service->createGame('player-105', 'draw-one');

        $first = $service->act($game, 'player-105', 'draw', [], 'retry-draw-key', 1);
        $retry = $service->act($first, 'player-105', 'draw', [], 'retry-draw-key', 1);

        self::assertSame($first->state, $retry->state);
        self::assertSame($first->state_version, $retry->state_version);
        self::assertSame($first->moves_count, $retry->moves_count);
        self::assertSame(1, SolitaireGame::query()->where('player_id', 'player-105')->first()->moves_count);
    }

    public function test_same_idempotency_key_cannot_be_reused_for_a_different_action(): void
    {
        $service = app(SolitaireGameService::class);
        $game = $service->createGame('player-102', 'draw-one');

        $service->act($game, 'player-102', 'draw', [], 'stable-action-key', 1);

        $this->expectException(ValidationException::class);
        $service->act($game, 'player-102', 'move', [
            'source' => 'waste:0',
            'destination' => 'tableau:0',
            'card_id' => 'clubs-A',
        ], 'stable-action-key', 2);
    }

    public function test_a_different_player_cannot_read_or_change_another_players_game(): void
    {
        $game = app(SolitaireGameService::class)->createGame('owner-1', 'draw-three');

        $this->expectException(ModelNotFoundException::class);
        app(SolitaireGameService::class)->act($game, 'owner-2', 'draw', [], 'foreign-action', 1);
    }

    public function test_restart_reuses_the_same_deal_with_a_new_game_identity(): void
    {
        $service = app(SolitaireGameService::class);
        $game = $service->createGame('player-104', 'draw-three');
        $deck = $game->deck;
        $drawn = $service->act($game, 'player-104', 'draw', [], 'restart-test-draw', 1);

        $restarted = $service->restart($drawn, 'player-104', 2);

        self::assertSame($deck, $restarted->deck);
        self::assertNotSame($game->uuid, $restarted->uuid);
        self::assertNotSame($game->commitment, $restarted->commitment);
        self::assertSame('active', $restarted->status);
        self::assertSame(1, $restarted->state_version);
        self::assertSame([], $restarted->state['waste']);
        self::assertDatabaseHas('solitaire_classic_games', [
            'id' => $game->getKey(),
            'status' => 'abandoned',
        ]);
    }

    public function test_game_creation_rejects_a_second_active_game(): void
    {
        $service = app(SolitaireGameService::class);
        $service->createGame('player-103', 'draw-one');

        $this->expectException(ValidationException::class);
        $service->createGame('player-103', 'draw-three');
    }
}
