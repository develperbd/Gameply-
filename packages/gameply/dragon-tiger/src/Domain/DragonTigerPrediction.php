<?php

declare(strict_types=1);

namespace Gameply\DragonTiger\Domain;

use InvalidArgumentException;

final class DragonTigerPrediction
{
    public static function validate(string $prediction): void
    {
        if (in_array($prediction, ['dragon', 'tiger', 'tie'], true) === false) {
            throw new InvalidArgumentException('Choose Dragon, Tiger, or Tie.');
        }
    }

    public static function matches(string $prediction, string $winner): bool
    {
        self::validate($prediction);

        return $prediction === $winner;
    }
}
