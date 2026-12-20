<?php

declare(strict_types=1);

namespace Gameply\DragonTiger\Domain;

final class PracticeScorer
{
    public static function score(string $prediction, bool $matched): int
    {
        if ($matched === false) {
            return 0;
        }

        return max(0, (int) config('dragon-tiger.scores.'.$prediction, 0));
    }
}
