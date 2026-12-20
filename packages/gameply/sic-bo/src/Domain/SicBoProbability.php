<?php

declare(strict_types=1);

namespace Gameply\SicBo\Domain;

final class SicBoProbability
{
    private const SUM_COUNTS = [
        3 => 1,
        4 => 3,
        5 => 6,
        6 => 10,
        7 => 15,
        8 => 21,
        9 => 25,
        10 => 27,
        11 => 27,
        12 => 25,
        13 => 21,
        14 => 15,
        15 => 10,
        16 => 6,
        17 => 3,
        18 => 1,
    ];

    public static function totalOutcomes(): int
    {
        return 216;
    }

    public static function sumDistribution(): array
    {
        return self::SUM_COUNTS;
    }

    public static function countFor(string $type, ?int $value = null): int
    {
        return match ($type) {
            'big' => 105,
            'small' => 105,
            'exact_total' => $value !== null && $value >= 4 && $value <= 17 ? (self::SUM_COUNTS[$value] ?? 0) : 0,
            'any_triple' => 6,
            'specific_triple' => $value !== null && $value >= 1 && $value <= 6 ? 1 : 0,
            'specific_pair' => $value !== null && $value >= 1 && $value <= 6 ? 15 : 0,
            default => 0,
        };
    }
}
