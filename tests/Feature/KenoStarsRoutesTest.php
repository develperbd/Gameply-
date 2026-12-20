<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class KenoStarsRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_keno_stars_api(): void
    {
        $this->getJson('/keno-stars/rounds/current')->assertUnauthorized();
    }

    public function test_authenticated_player_can_load_number_grid_and_probability_distribution(): void
    {
        config()->set('keno-stars.enabled', true);
        $this->assertNotNull($this->app['router']->getRoutes()->getByName('keno-stars.index'));
        $player = $this->createUser();

        $this->actingAs($player)
            ->get('/keno-stars')
            ->assertOk()
            ->assertSee('KENO STARS')
            ->assertSee('1 to 80');

        $this->actingAs($player)
            ->getJson('/keno-stars/probabilities')
            ->assertOk()
            ->assertJsonPath('match_percentages.0', 22.718421);
    }

    public function test_disabled_module_hides_ui_and_api(): void
    {
        config()->set('keno-stars.enabled', false);
        $player = $this->createUser();

        $this->actingAs($player)->get('/keno-stars')->assertNotFound();
        $this->actingAs($player)->getJson('/keno-stars/rounds/current')->assertNotFound();
        $this->actingAs($player)->postJson('/keno-stars/rounds')->assertNotFound();
    }

    public function test_draw_and_nonce_are_hidden_until_five_picks_are_locked(): void
    {
        $player = $this->createUser();
        $response = $this->actingAs($player)->postJson('/keno-stars/rounds')->assertCreated();
        $roundId = $response->json('data.id');

        $response->assertJsonPath('data.status', 'selection_open')
            ->assertJsonPath('data.draw', null)
            ->assertJsonPath('data.nonce', null);

        $this->actingAs($player)
            ->postJson('/keno-stars/rounds/'.$roundId.'/selection', [
                'player_picks' => [1, 2, 3, 4, 5],
                'idempotency_key' => 'keno-selection',
                'state_version' => 1,
                'draw' => range(1, 20),
                'match_count' => 5,
                'score_awarded' => 999999,
                'player_id' => 'forged-player',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonCount(20, 'data.draw')
            ->assertJsonPath('data.player_picks', [1, 2, 3, 4, 5]);
    }

    public function test_foreign_player_cannot_read_or_submit_selection_for_another_round(): void
    {
        $owner = $this->createUser();
        $other = User::query()->create([
            'username' => 'keno-other',
            'name' => 'Other Keno Player',
            'email' => 'keno-other@example.test',
            'password' => 'StrongPassword123',
            'status' => 'active',
        ]);

        $roundId = $this->actingAs($owner)->postJson('/keno-stars/rounds')->assertCreated()->json('data.id');

        $this->actingAs($other)->getJson('/keno-stars/rounds/'.$roundId)->assertNotFound();
        $this->actingAs($other)->postJson('/keno-stars/rounds/'.$roundId.'/selection', [
            'player_picks' => [1, 2, 3, 4, 5],
            'idempotency_key' => 'foreign-keno-selection',
            'state_version' => 1,
        ])->assertNotFound();
    }

    private function createUser(): User
    {
        return User::query()->create([
            'username' => 'keno-player',
            'name' => 'Keno Player',
            'email' => 'keno-player@example.test',
            'password' => 'StrongPassword123',
            'status' => 'active',
        ]);
    }
}
