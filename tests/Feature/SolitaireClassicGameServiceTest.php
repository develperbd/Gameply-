<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Gameply\SolitaireClassic\Models\SolitaireGame;
use Gameply\SolitaireClassic\Services\SolitaireGameService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class SolitaireClassicGameServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_game_response_hides_stock_and_face_down_tableau_identities(): void
    {
        $user = $this->createUser('solitaire-player');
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

    public function test_game_deck_state_nonce_and_snapshots_are_encrypted_at_rest(): void
    {
        $game = app(SolitaireGameService::class)->createGame('player-encrypted', 'draw-one');
        $raw = DB::table('solitaire_classic_games')->where('id', $game->getKey())->first();
        $snapshot = DB::table('solitaire_classic_snapshots')->where('game_id', $game->getKey())->value('state');

        self::assertStringNotContainsString('clubs-A', $raw->deck);
        self::assertStringNotContainsString('clubs-A', $raw->state);
        self::assertStringNotContainsString('clubs-A', $raw->initial_state);
        self::assertStringNotContainsString('clubs-A', $snapshot);
        self::assertNotSame($game->nonce, $raw->nonce);
    }

    public function test_foreign_game_ids_return_not_found_through_the_controller_policy(): void
    {
        $owner = $this->createUser('solitaire-owner');
        $other = $this->createUser('solitaire-other');
        $game = app(SolitaireGameService::class)->createGame((string) $owner->getAuthIdentifier(), 'draw-one');

        $this->actingAs($other)
            ->getJson('/solitaire-classic/games/'.$game->getKey())
            ->assertNotFound();
    }

    public function test_solitaire_routes_return_not_found_when_the_module_is_disabled(): void
    {
        $user = $this->createUser('solitaire-disabled');
        config(['solitaire-classic.enabled' => false]);

        $this->actingAs($user)->get('/solitaire-classic')->assertNotFound();
    }

    public function test_stale_state_version_is_rejected_after_another_action(): void
    {
        $service = app(SolitaireGameService::class);
        $game = $service->createGame('player-stale-version', 'draw-one');
        $service->act($game, 'player-stale-version', 'draw', [], 'fresh-draw-key', 1);

        $this->expectException(ValidationException::class);
        $service->act($game, 'player-stale-version', 'draw', [], 'stale-draw-key', 1);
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

    public function test_undo_idempotent_retry_returns_latest_authoritative_state(): void
    {
        $service = app(SolitaireGameService::class);
        $game = $service->createGame('player-undo-retry', 'draw-one');
        $drawn = $service->act($game, 'player-undo-retry', 'draw', [], 'undo-retry-draw', 1);

        $undone = $service->undo($drawn, 'player-undo-retry', 'undo-retry-key', 2);
        $retry = $service->undo($undone, 'player-undo-retry', 'undo-retry-key', 2);

        self::assertSame($undone->state, $retry->state);
        self::assertSame($undone->state_version, $retry->state_version);
        self::assertSame($undone->snapshot_sequence, $retry->snapshot_sequence);
        self::assertSame(0, $retry->moves_count);
        self::assertSame(2, DB::table('solitaire_classic_moves')->where('game_id', $game->getKey())->count());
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

    public function test_delayed_idempotent_retry_returns_the_latest_authoritative_state(): void
    {
        $service = app(SolitaireGameService::class);
        $game = $service->createGame('player-delayed-retry', 'draw-one');

        $first = $service->act($game, 'player-delayed-retry', 'draw', [], 'delayed-retry-key', 1);
        $latest = $service->act($first, 'player-delayed-retry', 'draw', [], 'second-draw-key', 2);
        $retry = $service->act($latest, 'player-delayed-retry', 'draw', [], 'delayed-retry-key', 1);

        self::assertSame($latest->state, $retry->state);
        self::assertSame($latest->state_version, $retry->state_version);
        self::assertSame($latest->snapshot_sequence, $retry->snapshot_sequence);
        self::assertSame($latest->moves_count, $retry->moves_count);
        self::assertSame(2, SolitaireGame::query()->where('player_id', 'player-delayed-retry')->first()->moves_count);
    }

    public function test_a_different_player_cannot_change_another_players_game(): void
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

    public function test_create_endpoint_ignores_client_supplied_ownership_and_game_state(): void
    {
        $user = $this->createUser('solitaire-mass-assignment');

        $response = $this->actingAs($user)->postJson('/solitaire-classic/games', [
            'draw_mode' => 'draw-one',
            'player_id' => 'attacker-controlled-player',
            'status' => 'won',
            'deck' => [['id' => 'forged-card']],
            'state' => ['status' => 'won'],
            'moves_count' => 999,
        ]);

        $response->assertCreated();
        $game = SolitaireGame::query()->where('uuid', $response->json('data.uuid'))->firstOrFail();

        self::assertSame((string) $user->getAuthIdentifier(), (string) $game->player_id);
        self::assertSame('active', $game->status);
        self::assertCount(52, $game->deck);
        self::assertSame(0, $game->moves_count);
    }

    public function test_completed_game_replay_endpoint_verifies_commitment_and_initial_state(): void
    {
        $user = $this->createUser('solitaire-replay');
        $service = app(SolitaireGameService::class);
        $playerId = (string) $user->getAuthIdentifier();
        $game = $service->createGame($playerId, 'draw-one');
        $game = $service->act($game, $playerId, 'draw', [], 'replay-draw-1', 1);
        $completed = $service->abandon($game, $playerId, 2);

        $response = $this->actingAs($user)->getJson('/solitaire-classic/games/'.$completed->getKey().'/replay');

        $response->assertOk()
            ->assertJsonPath('verification.valid', true)
            ->assertJsonPath('verification.verified_moves', 1)
            ->assertJsonPath('verification.won', false)
            ->assertJsonPath('data.moves.0.action_type', 'draw')
            ->assertJsonMissingPath('data.moves.0.action');
    }

    public function test_solitaire_board_exposes_keyboard_operable_piles_and_card_selection_state(): void
    {
        $user = $this->createUser('solitaire-accessibility');

        $response = $this->actingAs($user)->get('/solitaire-classic');

        $response->assertOk()
            ->assertSee('role="group" tabindex="0" aria-label="Clubs foundation. Press Enter or Space to move the selected card here."', false)
            ->assertSee('role="group" tabindex="0" aria-label="Spades foundation. Press Enter or Space to move the selected card here."', false)
            ->assertSee("empty.setAttribute('role','button')", false)
            ->assertSee("button.setAttribute('aria-pressed','true')", false)
            ->assertSee('if(card){onCardClick(event);return;}', false)
            ->assertSee("selected.source.startsWith('foundation:')&&!pile.dataset.pile.startsWith('tableau:')", false)
            ->assertSee("if(source.startsWith('foundation:')){moveSelectedToPile(card.closest('[data-pile]'));return;}", false);
    }

    public function test_foundation_source_is_accepted_by_request_validation_when_rule_is_enabled(): void
    {
        config(['solitaire-classic.allow_foundation_return' => true]);
        $user = $this->createUser('solitaire-foundation-return');
        $game = app(SolitaireGameService::class)->createGame((string) $user->getAuthIdentifier(), 'draw-one');

        $response = $this->actingAs($user)->postJson('/solitaire-classic/games/'.$game->getKey().'/actions', [
            'action' => 'move',
            'source' => 'foundation:hearts',
            'destination' => 'tableau:0',
            'card_id' => 'hearts-A',
            'idempotency_key' => 'foundation-return-validation',
            'state_version' => 1,
        ]);

        $response->assertUnprocessable()
            ->assertJsonMissingPath('errors.source')
            ->assertJsonPath('errors.move.0', 'The selected card is not available.');
    }

    private function createUser(string $username): User
    {
        return User::query()->create([
            'username' => $username,
            'name' => $username,
            'email' => $username.'@example.test',
            'password' => 'password',
            'status' => 'active',
        ]);
    }
}
