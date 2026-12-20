<?php

declare(strict_types=1);

namespace Gameply\KenoStars\Domain;

use OverflowException;

final class KenoProbability
{
    public static function totalOutcomes(): int
    {
        return self::choose(80, 20);
    }

    public static function distribution(): array
    {
        $distribution = [];

        for ($matches = 0; $matches <= 5; $matches++) {
            $distribution[$matches] = self::choose(5, $matches) * self::choose(75, 20 - $matches);
        }

        return $distribution;
    }

    public static function percentage(int $favorable, ?int $total = null): float
    {
        return ($favorable / ($total ?? self::totalOutcomes())) * 100;
    }

    public static function choose(int $n, int $k): int
    {
        if ($n < 0 || $k < 0 || $k > $n) {
            return 0;
        }

        $k = min($k, $n - $k);
        $result = 1;

        for ($index = 1; $index <= $k; $index++) {
            $numerator = $n - $k + $index;
            $denominator = $index;
            $gcd = self::gcd($numerator, $denominator);
            $numerator = intdiv($numerator, $gcd);
            $denominator = intdiv($denominator, $gcd);
            $gcd = self::gcd($result, $denominator);
            $result = intdiv($result, $gcd);
            $denominator = intdiv($denominator, $gcd);

            if ($denominator !== 1) {
                throw new OverflowException('Combination reduction failed.');
            }

            if ($numerator !== 0 && $result > intdiv(PHP_INT_MAX, $numerator)) {
                throw new OverflowException('Combination exceeds the platform integer range.');
            }

            $result *= $numerator;
        }

        return $result;
    }

    private static function gcd(int $first, int $second): int
    {
        while ($second !== 0) {
            [$first, $second] = [$second, $first % $second];
        }

        return max(1, $first);
    }
}
