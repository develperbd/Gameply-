<?php

declare(strict_types=1);

namespace Gameply\RoyalRoulette\Tests\Feature;

use Gameply\RoyalRoulette\Models\RouletteRound;
use Gameply\RoyalRoulette\Services\RouletteRoundService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ResolveExpiredRouletteRoundsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_resolves_expired_rounds_and_leaves_open_rounds_untouched(): void
    {
        $service = app(RouletteRoundService::class);
        $expired = $service->createRound(10);
        $active = $service->createRound(120);

        $this->travel(11)->seconds();

        $this->artisan('royal-roulette:resolve-expired')
            ->expectsOutput('1 expired round(s) resolved.')
            ->assertExitCode(0);

        $this->assertSame('resolved', $expired->fresh()->status);
        $this->assertSame('open', $active->fresh()->status);
    }

    public function test_command_is_safe_when_no_rounds_are_expired(): void
    {
        app(RouletteRoundService::class)->createRound(120);

        $this->artisan('royal-roulette:resolve-expired')
            ->expectsOutput('0 expired round(s) resolved.')
            ->assertExitCode(0);
    }
}
