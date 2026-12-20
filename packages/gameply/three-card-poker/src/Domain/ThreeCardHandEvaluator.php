<?php

declare(strict_types=1);

namespace Gameply\ThreeCardPoker\Domain;

use InvalidArgumentException;

final class ThreeCardHandEvaluator
{
    private const LABELS = [
        'straight_flush' => 'Straight Flush',
        'three_of_a_kind' => 'Three of a Kind',
        'straight' => 'Straight',
        'flush' => 'Flush',
        'one_pair' => 'One Pair',
        'high_card' => 'High Card',
    ];

    public static function evaluate(array $cards): array
    {
        if (count($cards) !== 3) {
            throw new InvalidArgumentException('A Three Card Poker hand must contain exactly three cards.');
        }

        $identifiers = [];
        foreach ($cards as $card) {
            if (! isset($card['rank'], $card['suit'])) {
                throw new InvalidArgumentException('Every card must have a rank and suit.');
            }

            $identifiers[] = $card['rank'].'-'.$card['suit'];
        }

        if (count(array_unique($identifiers)) !== 3) {
            throw new InvalidArgumentException('A hand cannot contain duplicate cards.');
        }

        $ranks = array_map(self::rankValue(...), array_column($cards, 'rank'));
        rsort($ranks);
        $counts = array_count_values($ranks);
        arsort($counts);
        $frequencies = array_values($counts);
        $groups = array_keys($counts);
        $uniqueRanks = array_values(array_unique($ranks));
        rsort($uniqueRanks);
        $flush = count(array_unique(array_column($cards, 'suit'))) === 1;
        $straightHigh = self::straightHigh($uniqueRanks);
        $straight = $straightHigh !== null;

        [$category, $strength] = match (true) {
            $flush && $straight => ['straight_flush', [5, $straightHigh]],
            $frequencies === [3] => ['three_of_a_kind', [4, $groups[0]]],
            $straight => ['straight', [3, $straightHigh]],
            $flush => ['flush', array_merge([2], $ranks)],
            $frequencies === [2, 1] => ['one_pair', [1, $groups[0], $groups[1]]],
            default => ['high_card', array_merge([0], $ranks)],
        };

        return [
            'category' => $category,
            'label' => self::LABELS[$category],
            'strength' => $strength,
        ];
    }

    public static function compare(array $first, array $second): int
    {
        $length = max(count($first['strength']), count($second['strength']));

        for ($index = 0; $index < $length; $index++) {
            $left = $first['strength'][$index] ?? 0;
            $right = $second['strength'][$index] ?? 0;

            if ($left !== $right) {
                return $left <=> $right;
            }
        }

        return 0;
    }

    private static function rankValue(string $rank): int
    {
        return match ($rank) {
            'J' => 11,
            'Q' => 12,
            'K' => 13,
            'A' => 14,
            default => (int) $rank,
        };
    }

    private static function straightHigh(array $uniqueRanks): ?int
    {
        if (count($uniqueRanks) !== 3) {
            return null;
        }

        if ($uniqueRanks === [14, 3, 2]) {
            return 3;
        }

        for ($index = 1; $index < 3; $index++) {
            if ($uniqueRanks[$index] !== $uniqueRanks[$index - 1] - 1) {
                return null;
            }
        }

        return $uniqueRanks[0];
    }
}
