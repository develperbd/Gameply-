<?php

declare(strict_types=1);

namespace Gameply\CaribbeanPoker\Domain;

use InvalidArgumentException;

final class PokerHandEvaluator
{
    private const LABELS = [
        'royal_flush' => 'Royal Flush',
        'straight_flush' => 'Straight Flush',
        'four_of_a_kind' => 'Four of a Kind',
        'full_house' => 'Full House',
        'flush' => 'Flush',
        'straight' => 'Straight',
        'three_of_a_kind' => 'Three of a Kind',
        'two_pair' => 'Two Pair',
        'one_pair' => 'One Pair',
        'high_card' => 'High Card',
    ];

    public static function evaluate(array $cards): array
    {
        if (count($cards) !== 5) {
            throw new InvalidArgumentException('A poker hand must contain exactly five cards.');
        }

        $identifiers = [];
        foreach ($cards as $card) {
            if (! isset($card['rank'], $card['suit'])) {
                throw new InvalidArgumentException('Every card must have a rank and suit.');
            }

            $identifiers[] = $card['rank'].'-'.$card['suit'];
        }

        if (count(array_unique($identifiers)) !== 5) {
            throw new InvalidArgumentException('A poker hand cannot contain duplicate cards.');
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
        $pairRanks = array_keys(array_filter($counts, static fn (int $count): bool => $count === 2));
        rsort($pairRanks);

        [$category, $strength] = match (true) {
            $flush && $straight && $straightHigh === 14 => ['royal_flush', [9, 14]],
            $flush && $straight => ['straight_flush', [8, $straightHigh]],
            $frequencies === [4, 1] => ['four_of_a_kind', [7, $groups[0], $groups[1]]],
            $frequencies === [3, 2] => ['full_house', [6, $groups[0], $groups[1]]],
            $flush => ['flush', array_merge([5], $ranks)],
            $straight => ['straight', [4, $straightHigh]],
            $frequencies === [3, 1, 1] => ['three_of_a_kind', array_merge([3, $groups[0]], array_slice($groups, 1))],
            $frequencies === [2, 2, 1] => ['two_pair', [2, $pairRanks[0], $pairRanks[1], $groups[2]]],
            $frequencies === [2, 1, 1, 1] => ['one_pair', array_merge([1, $pairRanks[0]], array_slice($groups, 1))],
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
        if (count($uniqueRanks) !== 5) {
            return null;
        }

        if ($uniqueRanks === [14, 5, 4, 3, 2]) {
            return 5;
        }

        for ($index = 1; $index < 5; $index++) {
            if ($uniqueRanks[$index] !== $uniqueRanks[$index - 1] - 1) {
                return null;
            }
        }

        return $uniqueRanks[0];
    }
}
