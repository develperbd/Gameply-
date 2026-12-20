<?php

declare(strict_types=1);

namespace Gameply\DragonTiger\Tests\Feature;

use Gameply\DragonTiger\Domain\CardDeck;
use Gameply\DragonTiger\Models\DragonTigerRound;
use Gameply\DragonTiger\Services\DragonTigerRoundService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class DragonTigerRoundServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_round_commits_and_hides_both_cards_and_nonce(): void
    {
        $round = app(DragonTigerRoundService::class)->createRound('player-1');

        $this->assertSame('prediction_open', $round->status);
        $this->assertSame(64, strlen($round->commitment));
        $this->assertSame($round->commitment, CardDeck::commitment($round->uuid, $round->nonce, $round->dragon_card, $round->tiger_card));
        $this->assertArrayNotHasKey('dragon_card', $round->toArray());
        $this->assertArrayNotHasKey('tiger_card', $round->toArray());
        $this->assertArrayNotHasKey('deck', $round->toArray());
        $this->assertArrayNotHasKey('nonce', $round->toArray());
        $this->assertDatabaseHas('dragon_tiger_player_locks', ['player_id' => 'player-1']);
    }

    public function test_prediction_resolves_round_and_awards_fixed_score(): void
    {
        $round = $this->makeRound('A', 'K');
        $resolved = app(DragonTigerRoundService::class)->predict($round, 'player-1', 'dragon', 'dragon-win', 1);

        $this->assertSame('resolved', $resolved->status);
        $this->assertSame('dragon', $resolved->winner);
        $this->assertSame(14, $resolved->dragon_rank);
        $this->assertSame(13, $resolved->tiger_rank);
        $this->assertTrue($resolved->matched);
        $this->assertSame(10, $resolved->score_awarded);
    }

    public function test_tie_prediction_and_idempotent_retry_are_supported(): void
    {
        $round = $this->makeRound('Q', 'Q');
        $service = app(DragonTigerRoundService::class);

        $first = $service->predict($round, 'player-1', 'tie', 'tie-once', 1);
        $retry = $service->predict($round, 'player-1', 'tie', 'tie-once', 1);

        $this->assertSame('tie', $first->winner);
        $this->assertSame(25, $first->score_awarded);
        $this->assertSame($first->winner, $retry->winner);
        $this->assertDatabaseCount('dragon_tiger_actions', 1);
    }

    public function test_changed_prediction_after_resolution_is_rejected(): void
    {
        $service = app(DragonTigerRoundService::class);
        $round = $this->makeRound('5', '3');
        $service->predict($round, 'player-1', 'dragon', 'first', 1);

        $this->expectException(ValidationException::class);
        $service->predict($round, 'player-1', 'tiger', 'second', 1);
    }

    public function test_second_active_round_is_rejected(): void
    {
        $service = app(DragonTigerRoundService::class);
        $service->createRound('player-3');

        $this->expectException(ValidationException::class);
        $service->createRound('player-3');
    }

    public function test_hourly_round_quota_is_enforced(): void
    {
        config()->set('dragon-tiger.max_rounds_per_hour', 1);
        $service = app(DragonTigerRoundService::class);
        $round = $service->createRound('player-2');
        $round->forceFill(['status' => 'resolved'])->save();

        $this->expectException(ValidationException::class);
        $service->createRound('player-2');
    }

    private function makeRound(string $dragonRank, string $tigerRank): DragonTigerRound
    {
        $dragonCard = ['rank' => $dragonRank, 'suit' => 'clubs'];
        $tigerCard = ['rank' => $tigerRank, 'suit' => 'hearts'];
        $remaining = array_values(array_filter(CardDeck::shuffled(), static fn (array $card): bool => $card !== $dragonCard && $card !== $tigerCard));
        $deck = array_merge([$dragonCard, $tigerCard], $remaining);
        $uuid = (string) Str::uuid();
        $nonce = bin2hex(random_bytes(32));

        return DragonTigerRound::query()->create([
            'uuid' => $uuid,
            'player_id' => 'player-1',
            'status' => 'prediction_open',
            'dragon_card' => $dragonCard,
            'tiger_card' => $tigerCard,
            'deck' => $deck,
            'nonce' => $nonce,
            'commitment' => CardDeck::commitment($uuid, $nonce, $dragonCard, $tigerCard),
            'state_version' => 1,
        ]);
    }
}
