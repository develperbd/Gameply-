<?php

declare(strict_types=1);

namespace Gameply\LuckyWheel\Domain;

use Gameply\LuckyWheel\Contracts\RandomIntegerGenerator;
use InvalidArgumentException;

final class WeightedSegmentPicker
{
    public static function pick(array $segments, RandomIntegerGenerator $random): array
    {
        if ($segments === []) {
            throw new InvalidArgumentException('At least one active segment is required.');
        }

        $totalWeight = array_sum(array_column($segments, 'weight'));

        if ($totalWeight < 1) {
            throw new InvalidArgumentException('Active segment weights must total at least one.');
        }

        $ticket = $random->between(1, $totalWeight);
        $cumulative = 0;

        foreach ($segments as $segment) {
            $cumulative += (int) $segment['weight'];

            if ($ticket <= $cumulative) {
                return $segment;
            }
        }

        throw new InvalidArgumentException('Weighted segment selection failed.');
    }
}
