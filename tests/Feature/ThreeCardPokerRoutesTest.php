<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ThreeCardPokerRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_three_card_poker_api(): void
    {
        $this->getJson('/three-card-poker/rounds/current')->assertUnauthorized();
    }

    public function test_authenticated_player_can_load_table(): void
    {
        $player = $this->createUser();

        $this->actingAs($player)
            ->get('/three-card-poker')
            ->assertOk()
            ->assertSee('THREE CARD POKER')
            ->assertSee('Continue')
            ->assertSee('Fold');
    }

    public function test_disabled_module_hides_page_and_api(): void
    {
        config()->set('three-card-poker.enabled', false);
        $player = $this->createUser();

        $this->actingAs($player)->get('/three-card-poker')->assertNotFound();
        $this->actingAs($player)->getJson('/three-card-poker/rounds/current')->assertNotFound();
        $this->actingAs($player)->postJson('/three-card-poker/rounds')->assertNotFound();
    }

    public function test_player_cards_are_returned_but_dealer_hand_and_deck_are_hidden_until_decision(): void
    {
        $player = $this->createUser();
        $response = $this->actingAs($player)->postJson('/three-card-poker/rounds')->assertCreated();

        $roundId = $response->json('data.id');
        $response->assertJsonCount(3, 'data.player_cards')
            ->assertJsonPath('data.dealer_cards', null)
            ->assertJsonPath('data.revealed_deck', null);

        $this->actingAs($player)
            ->postJson('/three-card-poker/rounds/'.$roundId.'/decision', [
                'decision' => 'continue',
                'idempotency_key' => 'three-card-decision',
                'state_version' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonCount(3, 'data.dealer_cards')
            ->assertJsonCount(52, 'data.revealed_deck');
    }

    public function test_foreign_player_cannot_read_or_resolve_another_players_round(): void
    {
        $owner = $this->createUser();
        $other = User::query()->create([
            'username' => 'three-card-other',
            'name' => 'Other Player',
            'email' => 'three-card-other@example.test',
            'password' => 'StrongPassword123',
            'status' => 'active',
        ]);

        $roundId = $this->actingAs($owner)->postJson('/three-card-poker/rounds')->assertCreated()->json('data.id');

        $this->actingAs($other)->getJson('/three-card-poker/rounds/'.$roundId)->assertNotFound();
        $this->actingAs($other)->postJson('/three-card-poker/rounds/'.$roundId.'/decision', [
            'decision' => 'continue',
            'idempotency_key' => 'foreign-round-decision',
            'state_version' => 1,
        ])->assertNotFound();
    }

    private function createUser(): User
    {
        return User::query()->create([
            'username' => 'three-card-player',
            'name' => 'Three Card Player',
            'email' => 'three-card-player@example.test',
            'password' => 'StrongPassword123',
            'status' => 'active',
        ]);
    }
}
