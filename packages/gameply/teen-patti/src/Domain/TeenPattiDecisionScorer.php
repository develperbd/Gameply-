<?php

declare(strict_types=1);

namespace Gameply\TeenPatti\Domain;

final class TeenPattiDecisionScorer
{
    public static function outcome(string $decision, string $winner): string
    {
        if ($decision === 'showdown') {
            return match ($winner) {
                'player' => 'player_win',
                'dealer' => 'player_loss',
                default => 'tie',
            };
        }

        return $winner === 'dealer' ? 'good_fold' : 'bad_fold';
    }

    public static function score(string $decision, string $winner): int
    {
        return match (self::outcome($decision, $winner)) {
            'player_win' => 40,
            'tie' => 10,
            'good_fold' => 15,
            default => 0,
        };
    }
}
