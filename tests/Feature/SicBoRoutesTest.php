<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SicBoRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_sic_bo_api(): void
    {
        $this->getJson('/sic-bo/rounds/current')->assertUnauthorized();
    }

    public function test_authenticated_player_can_load_sic_bo_table_and_probability_panel(): void
    {
        config()->set('sic-bo.enabled', true);
        $this->assertNotNull($this->app['router']->getRoutes()->getByName('sic-bo.index'));
        $player = $this->createUser();

        $this->actingAs($player)
            ->get('/sic-bo')
            ->assertOk()
            ->assertSee('SIC BO')
            ->assertSee('Big')
            ->assertSee('Small');

        $this->actingAs($player)
            ->getJson('/sic-bo/probabilities')
            ->assertOk()
            ->assertJsonPath('total_outcomes', 216)
            ->assertJsonPath('counts.big', 105)
            ->assertJsonPath('counts.small', 105);
    }

    public function test_disabled_module_hides_ui_and_api(): void
    {
        config()->set('sic-bo.enabled', false);
        $player = $this->createUser();

        $this->actingAs($player)->get('/sic-bo')->assertNotFound();
        $this->actingAs($player)->getJson('/sic-bo/rounds/current')->assertNotFound();
        $this->actingAs($player)->postJson('/sic-bo/rounds')->assertNotFound();
    }

    public function test_dice_and_nonce_are_hidden_until_prediction_is_locked(): void
    {
        $player = $this->createUser();
        $response = $this->actingAs($player)->postJson('/sic-bo/rounds')->assertCreated();
        $roundId = $response->json('data.id');

        $response->assertJsonPath('data.status', 'prediction_open')
            ->assertJsonPath('data.dice', null)
            ->assertJsonPath('data.nonce', null);

        $resolved = $this->actingAs($player)
            ->postJson('/sic-bo/rounds/'.$roundId.'/prediction', [
                'prediction_type' => 'any_triple',
                'prediction_value' => null,
                'idempotency_key' => 'sic-bo-prediction',
                'state_version' => 1,
                'dice' => [6, 6, 6],
                'score_awarded' => 999999,
                'player_id' => 'forged-player',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonCount(3, 'data.dice');

        $nonce = $resolved->json('data.nonce');
        $this->assertIsString($nonce);
        $this->assertSame(64, strlen($nonce));
    }

    public function test_foreign_player_cannot_read_or_predict_another_players_round(): void
    {
        $owner = $this->createUser();
        $other = User::query()->create([
            'username' => 'sic-bo-other',
            'name' => 'Other Sic Bo Player',
            'email' => 'sic-bo-other@example.test',
            'password' => 'StrongPassword123',
            'status' => 'active',
        ]);

        $roundId = $this->actingAs($owner)->postJson('/sic-bo/rounds')->assertCreated()->json('data.id');

        $this->actingAs($other)->getJson('/sic-bo/rounds/'.$roundId)->assertNotFound();
        $this->actingAs($other)->postJson('/sic-bo/rounds/'.$roundId.'/prediction', [
            'prediction_type' => 'big',
            'idempotency_key' => 'foreign-prediction',
            'state_version' => 1,
        ])->assertNotFound();
    }

    private function createUser(): User
    {
        return User::query()->create([
            'username' => 'sic-bo-player',
            'name' => 'Sic Bo Player',
            'email' => 'sic-bo-player@example.test',
            'password' => 'StrongPassword123',
            'status' => 'active',
        ]);
    }
}
