<?php

declare(strict_types=1);

namespace Gameply\RoyalRoulette\Console\Commands;

use Gameply\RoyalRoulette\Models\RouletteRound;
use Gameply\RoyalRoulette\Services\RouletteRoundService;
use Illuminate\Console\Command;
use Throwable;

final class ResolveExpiredRouletteRounds extends Command
{
    protected $signature = 'royal-roulette:resolve-expired';

    protected $description = 'Resolve expired Royal Roulette practice rounds.';

    public function handle(RouletteRoundService $service): int
    {
        $resolved = 0;
        $failed = 0;

        RouletteRound::query()
            ->where('status', 'open')
            ->where('closes_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($rounds) use ($service, &$resolved, &$failed): void {
                foreach ($rounds as $round) {
                    try {
                        $service->resolve($round);
                        $resolved++;
                    } catch (Throwable $exception) {
                        $failed++;
                        report($exception);
                        $this->error('Could not resolve round '.$round->uuid.'.');
                    }
                }
            });

        $this->info($resolved.' expired round(s) resolved.');

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
