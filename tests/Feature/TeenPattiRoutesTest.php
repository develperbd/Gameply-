<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class TeenPattiRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_teen_patti_api(): void
    {
        $this->getJson('/teen-patti/rounds/current')->assertUnauthorized();
    }

    public function test_authenticated_player_can_load_teen_patti_table(): void
    {
        config()->set('teen-patti.enabled', true);
        $this->assertNotNull($this->app['router']->getRoutes()->getByName('teen-patti.index'));

        $this->actingAs($this->createUser())
            ->get('/teen-patti')
            ->assertOk()
            ->assertSee('TEEN PATTI')
            ->assertSee('Showdown')
            ->assertSee('Fold');
    }

    public function test_disabled_module_hides_ui_and_api(): void
    {
        config()->set('teen-patti.enabled', false);
        $player = $this->createUser();

        $this->actingAs($player)->get('/teen-patti')->assertNotFound();
        $this->actingAs($player)->getJson('/teen-patti/rounds/current')->assertNotFound();
        $this->actingAs($player)->postJson('/teen-patti/rounds')->assertNotFound();
    }

    public function test_player_hand_is_visible_but_dealer_hand_deck_and_nonce_are_hidden_before_decision(): void
    {
        $player = $this->createUser();
        $response = $this->actingAs($player)->postJson('/teen-patti/rounds')->assertCreated();
        $roundId = $response->json('data.id');

        $response->assertJsonPath('data.status', 'decision_open')
            ->assertJsonCount(3, 'data.player_cards')
            ->assertJsonPath('data.dealer_cards', null)
            ->assertJsonPath('data.revealed_deck', null)
            ->assertJsonPath('data.nonce', null);

        $this->assertSame(64, strlen($response->json('data.commitment')));
        $identities = array_map(
            static fn (array $card): string => $card['rank'].':'.$card['suit'],
            $response->json('data.player_cards'),
        );
        $this->assertCount(3, array_unique($identities));
    }

    public function test_player_cannot_create_a_second_open_decision_round(): void
    {
        $player = $this->createUser();
        $this->actingAs($player)->postJson('/teen-patti/rounds')->assertCreated();

        $this->actingAs($player)
            ->postJson('/teen-patti/rounds')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('round');

        $this->assertDatabaseCount('teen_patti_rounds', 1);
    }

    public function test_hands_deck_and_nonce_are_encrypted_at_rest_and_creation_event_is_safe(): void
    {
        $player = $this->createUser();
        $roundId = $this->actingAs($player)->postJson('/teen-patti/rounds')->assertCreated()->json('data.id');

        $stored = DB::table('teen_patti_rounds')->where('id', $roundId)->first();
        $this->assertIsString($stored->player_cards);
        $this->assertIsString($stored->dealer_cards);
        $this->assertIsString($stored->deck);
        $this->assertIsString($stored->nonce);
        $this->assertStringNotContainsString('"rank"', $stored->player_cards);
        $this->assertStringNotContainsString('"rank"', $stored->dealer_cards);

        $event = DB::table('teen_patti_events')->where('round_id', $roundId)->first();
        $this->assertStringNotContainsString('nonce', (string) $event->metadata);
        $this->assertStringNotContainsString('dealer_cards', (string) $event->metadata);
    }

    public function test_hourly_round_quota_is_enforced_after_completed_rounds(): void
    {
        config()->set('teen-patti.max_rounds_per_hour', 1);
        $player = $this->createUser();
        $roundId = $this->actingAs($player)->postJson('/teen-patti/rounds')->assertCreated()->json('data.id');

        $this->actingAs($player)->postJson('/teen-patti/rounds/'.$roundId.'/decision', [
            'decision' => 'showdown',
            'idempotency_key' => 'quota-round-decision',
            'state_version' => 1,
        ])->assertOk();

        $this->actingAs($player)
            ->postJson('/teen-patti/rounds')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('round');

        $this->assertDatabaseCount('teen_patti_rounds', 1);
    }

    public function test_showdown_resolves_and_reveals_dealer_hand_and_verification_payload(): void
    {
        $player = $this->createUser();
        $created = $this->actingAs($player)->postJson('/teen-patti/rounds')->assertCreated();
        $roundId = $created->json('data.id');

        $resolved = $this->actingAs($player)
            ->postJson('/teen-patti/rounds/'.$roundId.'/decision', [
                'decision' => 'showdown',
                'idempotency_key' => 'teen-patti-showdown',
                'state_version' => 1,
                'player_cards' => [],
                'dealer_cards' => [],
                'winner' => 'dealer',
                'score_awarded' => 999999,
                'player_id' => 'forged-player',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonCount(3, 'data.player_cards')
            ->assertJsonCount(3, 'data.dealer_cards')
            ->assertJsonCount(52, 'data.revealed_deck');

        $nonce = $resolved->json('data.nonce');
        $this->assertIsString($nonce);
        $this->assertSame(64, strlen($nonce));
        $this->assertContains($resolved->json('data.winner'), ['player', 'dealer', 'tie']);
        $sixCards = array_merge($resolved->json('data.player_cards'), $resolved->json('data.dealer_cards'));
        $identities = array_map(static fn (array $card): string => $card['rank'].':'.$card['suit'], $sixCards);
        $this->assertCount(6, array_unique($identities));
        $this->assertContains($resolved->json('data.score_awarded'), [0, 10, 40]);
    }

    public function test_idempotent_retry_returns_same_resolved_round(): void
    {
        $player = $this->createUser();
        $roundId = $this->actingAs($player)->postJson('/teen-patti/rounds')->assertCreated()->json('data.id');
        $payload = [
            'decision' => 'fold',
            'idempotency_key' => 'same-teen-patti-decision',
            'state_version' => 1,
        ];

        $first = $this->actingAs($player)->postJson('/teen-patti/rounds/'.$roundId.'/decision', $payload)->assertOk();
        $retry = $this->actingAs($player)->postJson('/teen-patti/rounds/'.$roundId.'/decision', $payload)->assertOk();

        $this->assertSame($first->json('data.outcome'), $retry->json('data.outcome'));
        $this->assertDatabaseCount('teen_patti_actions', 1);
    }

    public function test_changed_idempotent_decision_and_stale_state_are_rejected(): void
    {
        $player = $this->createUser();
        $roundId = $this->actingAs($player)->postJson('/teen-patti/rounds')->assertCreated()->json('data.id');

        $this->actingAs($player)->postJson('/teen-patti/rounds/'.$roundId.'/decision', [
            'decision' => 'showdown',
            'idempotency_key' => 'immutable-decision',
            'state_version' => 1,
        ])->assertOk();

        $this->actingAs($player)->postJson('/teen-patti/rounds/'.$roundId.'/decision', [
            'decision' => 'fold',
            'idempotency_key' => 'immutable-decision',
            'state_version' => 1,
        ])->assertUnprocessable();

        $secondRoundId = $this->actingAs($player)->postJson('/teen-patti/rounds')->assertCreated()->json('data.id');
        $this->actingAs($player)->postJson('/teen-patti/rounds/'.$secondRoundId.'/decision', [
            'decision' => 'showdown',
            'idempotency_key' => 'stale-decision',
            'state_version' => 2,
        ])->assertUnprocessable()->assertJsonValidationErrors('state_version');
    }

    public function test_foreign_player_cannot_read_or_decide_another_players_round(): void
    {
        $owner = $this->createUser();
        $other = User::query()->create([
            'username' => 'teen-patti-other',
            'name' => 'Other Player',
            'email' => 'teen-patti-other@example.test',
            'password' => 'StrongPassword123',
            'status' => 'active',
        ]);

        $roundId = $this->actingAs($owner)->postJson('/teen-patti/rounds')->assertCreated()->json('data.id');

        $this->actingAs($other)->getJson('/teen-patti/rounds/'.$roundId)->assertNotFound();
        $this->actingAs($other)->postJson('/teen-patti/rounds/'.$roundId.'/decision', [
            'decision' => 'showdown',
            'idempotency_key' => 'foreign-decision',
            'state_version' => 1,
        ])->assertNotFound();
    }

    private function createUser(): User
    {
        return User::query()->create([
            'username' => 'teen-patti-player',
            'name' => 'Teen Patti Player',
            'email' => 'teen-patti-player@example.test',
            'password' => 'StrongPassword123',
            'status' => 'active',
        ]);
    }
}
