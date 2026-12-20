<?php

declare(strict_types=1);

namespace Gameply\KenoStars\Domain;

use InvalidArgumentException;

final class KenoSelection
{
    public static function canonicalize(array $picks): array
    {
        if (count($picks) !== 5) {
            throw new InvalidArgumentException('Select exactly five numbers.');
        }

        foreach ($picks as $pick) {
            if (is_int($pick) === false || $pick < 1 || $pick > 80) {
                throw new InvalidArgumentException('Every selection must be an integer from 1 to 80.');
            }
        }

        $canonical = array_values(array_unique($picks));

        if (count($canonical) !== 5) {
            throw new InvalidArgumentException('Your five numbers must be unique.');
        }

        sort($canonical);

        return $canonical;
    }
}
