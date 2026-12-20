<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DragonTigerRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_dragon_tiger_api(): void
    {
        $this->getJson('/dragon-tiger/rounds/current')->assertUnauthorized();
    }

    public function test_authenticated_player_can_load_dragon_tiger_table(): void
    {
        config()->set('dragon-tiger.enabled', true);
        $this->assertNotNull($this->app['router']->getRoutes()->getByName('dragon-tiger.index'));
        $player = $this->createUser();

        $this->actingAs($player)
            ->get('/dragon-tiger')
            ->assertOk()
            ->assertSee('DRAGON TIGER')
            ->assertSee('Dragon')
            ->assertSee('Tiger');
    }

    public function test_disabled_module_hides_ui_and_api(): void
    {
        config()->set('dragon-tiger.enabled', false);
        $player = $this->createUser();

        $this->actingAs($player)->get('/dragon-tiger')->assertNotFound();
        $this->actingAs($player)->getJson('/dragon-tiger/rounds/current')->assertNotFound();
        $this->actingAs($player)->postJson('/dragon-tiger/rounds')->assertNotFound();
    }

    public function test_cards_and_deck_are_hidden_until_prediction_is_locked(): void
    {
        $player = $this->createUser();
        $response = $this->actingAs($player)->postJson('/dragon-tiger/rounds')->assertCreated();
        $roundId = $response->json('data.id');

        $response->assertJsonPath('data.status', 'prediction_open')
            ->assertJsonPath('data.dragon_card', null)
            ->assertJsonPath('data.tiger_card', null)
            ->assertJsonPath('data.revealed_deck', null)
            ->assertJsonPath('data.nonce', null);

        $resolved = $this->actingAs($player)
            ->postJson('/dragon-tiger/rounds/'.$roundId.'/prediction', [
                'prediction' => 'dragon',
                'idempotency_key' => 'dragon-tiger-prediction',
                'state_version' => 1,
                'winner' => 'dragon',
                'score_awarded' => 999999,
                'player_id' => 'forged-player',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonCount(52, 'data.revealed_deck');

        $matched = $resolved->json('data.matched');
        $this->assertIsBool($matched);
        $this->assertSame($matched ? 10 : 0, $resolved->json('data.score_awarded'));
    }

    public function test_foreign_player_cannot_read_or_predict_another_players_round(): void
    {
        $owner = $this->createUser();
        $other = User::query()->create([
            'username' => 'dragon-tiger-other',
            'name' => 'Other Player',
            'email' => 'dragon-tiger-other@example.test',
            'password' => 'StrongPassword123',
            'status' => 'active',
        ]);

        $roundId = $this->actingAs($owner)->postJson('/dragon-tiger/rounds')->assertCreated()->json('data.id');

        $this->actingAs($other)->getJson('/dragon-tiger/rounds/'.$roundId)->assertNotFound();
        $this->actingAs($other)->postJson('/dragon-tiger/rounds/'.$roundId.'/prediction', [
            'prediction' => 'dragon',
            'idempotency_key' => 'foreign-prediction',
            'state_version' => 1,
        ])->assertNotFound();
    }

    private function createUser(): User
    {
        return User::query()->create([
            'username' => 'dragon-tiger-player',
            'name' => 'Dragon Tiger Player',
            'email' => 'dragon-tiger-player@example.test',
            'password' => 'StrongPassword123',
            'status' => 'active',
        ]);
    }
}
