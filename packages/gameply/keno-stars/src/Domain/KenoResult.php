<?php

declare(strict_types=1);

namespace Gameply\KenoStars\Domain;

final class KenoResult
{
    public static function matches(array $picks, array $draw): array
    {
        $matches = array_values(array_intersect($picks, $draw));
        sort($matches);

        return $matches;
    }
}
