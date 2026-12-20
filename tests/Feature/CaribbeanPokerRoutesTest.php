<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Gameply\CaribbeanPoker\Models\CaribbeanPokerRound;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CaribbeanPokerRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_caribbean_poker_api(): void
    {
        $this->getJson('/caribbean-poker/rounds/current')->assertUnauthorized();
    }

    public function test_authenticated_player_can_load_custom_table(): void
    {
        $player = $this->createUser();

        $this->actingAs($player)
            ->get('/caribbean-poker')
            ->assertOk()
            ->assertSee('CARIBBEAN POKER')
            ->assertSee('Continue')
            ->assertSee('Fold');
    }

    public function test_disabled_module_hides_player_page_and_api(): void
    {
        config()->set('caribbean-poker.enabled', false);
        $player = $this->createUser();

        $this->actingAs($player)->get('/caribbean-poker')->assertNotFound();
        $this->actingAs($player)->getJson('/caribbean-poker/rounds/current')->assertNotFound();
        $this->actingAs($player)->postJson('/caribbean-poker/rounds')->assertNotFound();
    }

    public function test_create_round_hides_dealer_cards_and_ignores_forged_player_id(): void
    {
        $player = $this->createUser();

        $this->actingAs($player)
            ->postJson('/caribbean-poker/rounds', ['player_id' => 'forged-player-id'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'decision_open')
            ->assertJsonCount(5, 'data.player_cards')
            ->assertJsonPath('data.dealer_cards', null)
            ->assertJsonPath('data.revealed_deck', null);

        $this->assertDatabaseHas('caribbean_poker_rounds', ['player_id' => (string) $player->id]);
        $this->assertDatabaseMissing('caribbean_poker_rounds', ['player_id' => 'forged-player-id']);
    }

    public function test_only_owner_can_read_or_resolve_round_and_resolution_reveals_dealer_hand(): void
    {
        $owner = $this->createUser();
        $other = $this->createUser([
            'username' => 'caribbean-other',
            'email' => 'caribbean-other@example.test',
        ]);

        $response = $this->actingAs($owner)->postJson('/caribbean-poker/rounds')->assertCreated();
        $roundId = $response->json('data.id');

        $this->actingAs($other)->getJson('/caribbean-poker/rounds/'.$roundId)->assertNotFound();
        $this->actingAs($other)->postJson('/caribbean-poker/rounds/'.$roundId.'/decision', [
            'decision' => 'continue',
            'idempotency_key' => 'foreign-decision',
            'state_version' => 1,
        ])->assertNotFound();

        $this->actingAs($owner)
            ->postJson('/caribbean-poker/rounds/'.$roundId.'/decision', [
                'decision' => 'continue',
                'idempotency_key' => 'owner-decision',
                'state_version' => 1,
                'player_id' => 'forged-player-id',
                'score_awarded' => 999999,
                'dealer_qualifies' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonCount(5, 'data.dealer_cards')
            ->assertJsonCount(52, 'data.revealed_deck')
            ->assertJsonPath('data.state_version', 2);

        $this->assertDatabaseHas('caribbean_poker_rounds', [
            'id' => $roundId,
            'player_id' => (string) $owner->id,
        ]);
        $this->assertDatabaseMissing('caribbean_poker_rounds', [
            'id' => $roundId,
            'player_id' => 'forged-player-id',
        ]);
    }

    public function test_decision_is_locked_and_invalid_values_are_rejected(): void
    {
        $player = $this->createUser();
        $response = $this->actingAs($player)->postJson('/caribbean-poker/rounds')->assertCreated();
        $roundId = $response->json('data.id');

        $this->actingAs($player)
            ->postJson('/caribbean-poker/rounds/'.$roundId.'/decision', [
                'decision' => 'maybe',
                'idempotency_key' => 'invalid-decision',
                'state_version' => 1,
            ])
            ->assertUnprocessable();

        $this->actingAs($player)
            ->postJson('/caribbean-poker/rounds/'.$roundId.'/decision', [
                'decision' => 'fold',
                'idempotency_key' => 'valid-decision',
                'state_version' => 1,
            ])
            ->assertOk();

        $this->actingAs($player)
            ->postJson('/caribbean-poker/rounds/'.$roundId.'/decision', [
                'decision' => 'continue',
                'idempotency_key' => 'second-decision',
                'state_version' => 1,
            ])
            ->assertUnprocessable();
    }

    private function createUser(array $overrides = []): User
    {
        return User::query()->create(array_merge([
            'username' => 'caribbean-player',
            'name' => 'Caribbean Player',
            'email' => 'caribbean-player@example.test',
            'password' => 'StrongPassword123',
            'status' => 'active',
        ], $overrides));
    }
}
