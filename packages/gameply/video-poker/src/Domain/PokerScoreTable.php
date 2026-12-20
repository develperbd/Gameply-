<?php

declare(strict_types=1);

namespace Gameply\VideoPoker\Domain;

final class PokerScoreTable
{
    public static function score(string $category): int
    {
        return (int) config('video-poker.scores.'.$category, 0);
    }
}
