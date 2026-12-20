<?php

declare(strict_types=1);

namespace Gameply\KenoStars\Domain;

final class KenoScorer
{
    public static function score(int $matches): int
    {
        return max(0, (int) config('keno-stars.scores.'.$matches, 0));
    }
}
