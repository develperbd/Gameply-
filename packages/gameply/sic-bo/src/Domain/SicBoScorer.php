<?php

declare(strict_types=1);

namespace Gameply\SicBo\Domain;

final class SicBoScorer
{
    public static function score(string $type, bool $matched): int
    {
        if ($matched === false) {
            return 0;
        }

        return max(0, (int) config('sic-bo.scores.'.$type, 0));
    }
}
