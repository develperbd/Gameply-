<?php

declare(strict_types=1);

namespace Gameply\SicBo\Domain;

use InvalidArgumentException;

final class SicBoPrediction
{
    private const TYPES = ['big', 'small', 'exact_total', 'any_triple', 'specific_triple', 'specific_pair'];

    public static function validate(string $type, ?int $value): void
    {
        if (in_array($type, self::TYPES, true) === false) {
            throw new InvalidArgumentException('Choose a supported Sic Bo prediction.');
        }

        if (in_array($type, ['exact_total'], true)) {
            if ($value === null || $value < 4 || $value > 17) {
                throw new InvalidArgumentException('Exact total must be between 4 and 17.');
            }

            return;
        }

        if (in_array($type, ['specific_triple', 'specific_pair'], true)) {
            if ($value === null || $value < 1 || $value > 6) {
                throw new InvalidArgumentException('Choose a dice face between 1 and 6.');
            }

            return;
        }

        if ($value !== null) {
            throw new InvalidArgumentException('This prediction does not accept a value.');
        }
    }

    public static function matches(array $dice, string $type, ?int $value): bool
    {
        if (count($dice) !== 3) {
            throw new InvalidArgumentException('A Sic Bo result must contain exactly three dice.');
        }

        foreach ($dice as $die) {
            if (is_int($die) === false || $die < 1 || $die > 6) {
                throw new InvalidArgumentException('Every die result must be between 1 and 6.');
            }
        }

        self::validate($type, $value);
        $sum = DiceRoll::sum($dice);
        $triple = DiceRoll::isTriple($dice);
        $counts = array_count_values($dice);

        return match ($type) {
            'big' => $sum >= 11 && $sum <= 17 && $triple === false,
            'small' => $sum >= 4 && $sum <= 10 && $triple === false,
            'exact_total' => $sum === $value,
            'any_triple' => $triple,
            'specific_triple' => $triple && $dice[0] === $value,
            'specific_pair' => $triple === false && ($counts[$value] ?? 0) === 2,
        };
    }
}
