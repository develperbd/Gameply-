<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Gameply\LuckyWheel\Models\LuckyWheelSegment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

final class LuckyWheelRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_lucky_wheel_api(): void
    {
        $this->getJson('/lucky-wheel/spins/current')->assertUnauthorized();
    }

    public function test_authenticated_player_can_load_wheel_and_create_committed_spin(): void
    {
        config()->set('lucky-wheel.enabled', true);
        $this->assertNotNull($this->app['router']->getRoutes()->getByName('lucky-wheel.index'));
        $player = $this->createUser();

        $this->actingAs($player)
            ->get('/lucky-wheel')
            ->assertOk()
            ->assertSee('LUCKY WHEEL')
            ->assertSee('Spin the wheel');

        $response = $this->actingAs($player)->postJson('/lucky-wheel/spins')->assertCreated();
        $response->assertJsonPath('data.status', 'spin_open')
            ->assertJsonCount(8, 'data.segment_snapshot')
            ->assertJsonPath('data.winning_segment', null)
            ->assertJsonPath('data.nonce', null);
    }

    public function test_player_cannot_open_manager_ui_without_permission(): void
    {
        $player = $this->createUser();

        $this->actingAs($player)->get('/lucky-wheel/manage')->assertForbidden();
        $this->actingAs($player)->postJson('/lucky-wheel/manage/segments', [
            'segment_key' => 'extra-star',
            'label' => 'Extra Star',
            'weight' => 10,
            'practice_score' => 10,
            'color' => '#123456',
            'sort_order' => 9,
            'is_active' => true,
        ])->assertForbidden();
    }

    public function test_authorized_manager_can_create_segment_and_validation_preserves_minimum_active_count(): void
    {
        Gate::define('lucky-wheel.manage', fn (User $user): bool => true);
        $manager = $this->createUser();

        $this->actingAs($manager)->get('/lucky-wheel/manage')->assertOk()->assertSee('LUCKY WHEEL MANAGER');

        $this->actingAs($manager)->postJson('/lucky-wheel/manage/segments', [
            'segment_key' => 'extra-star',
            'label' => 'Extra Star',
            'weight' => 10,
            'practice_score' => 10,
            'color' => '#123456',
            'sort_order' => 9,
            'is_active' => true,
        ])->assertCreated();

        $this->assertDatabaseCount('lucky_wheel_segments', 9);

        $first = LuckyWheelSegment::query()->firstOrFail();
        $this->actingAs($manager)
            ->patchJson('/lucky-wheel/manage/segments/'.$first->getKey().'/status', ['is_active' => false])
            ->assertUnprocessable();

        $this->assertTrue($first->fresh()->is_active);
    }

    public function test_disabled_module_hides_player_and_manager_routes(): void
    {
        config()->set('lucky-wheel.enabled', false);
        $player = $this->createUser();

        $this->actingAs($player)->get('/lucky-wheel')->assertNotFound();
        $this->actingAs($player)->postJson('/lucky-wheel/spins')->assertNotFound();
        $this->actingAs($player)->get('/lucky-wheel/manage')->assertNotFound();
    }

    private function createUser(): User
    {
        return User::query()->create([
            'username' => 'lucky-wheel-player',
            'name' => 'Lucky Wheel Player',
            'email' => 'lucky-wheel-player@example.test',
            'password' => 'StrongPassword123',
            'status' => 'active',
        ]);
    }
}
