<?php

declare(strict_types=1);

namespace Gameply\VideoPoker\Domain;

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
        'jacks_or_better' => 'Jacks or Better',
        'high_card' => 'No Paying Hand',
    ];

    public static function evaluate(array $cards): array
    {
        if (5 !== count($cards)) {
            throw new \InvalidArgumentException('A poker hand must contain exactly five cards.');
        }

        $ranks = array_map(self::rankValue(...), array_column($cards, 'rank'));
        rsort($ranks);
        $counts = array_count_values($ranks);
        arsort($counts);
        $frequencies = array_values($counts);
        $uniqueRanks = array_values(array_unique($ranks));
        rsort($uniqueRanks);

        $flush = 1 === count(array_unique(array_column($cards, 'suit')));
        $straightHigh = self::straightHigh($uniqueRanks);
        $straight = null !== $straightHigh;
        $pairRanks = array_keys(array_filter($counts, static fn (int $count): bool => 2 === $count));
        rsort($pairRanks);

        $category = match (true) {
            $flush && $straight && 14 === $straightHigh && [14, 13, 12, 11, 10] === $uniqueRanks => 'royal_flush',
            $flush && $straight => 'straight_flush',
            [4, 1] === $frequencies => 'four_of_a_kind',
            [3, 2] === $frequencies => 'full_house',
            $flush => 'flush',
            $straight => 'straight',
            [3, 1, 1] === $frequencies => 'three_of_a_kind',
            [2, 2, 1] === $frequencies => 'two_pair',
            [2, 1, 1, 1] === $frequencies && 11 <= $pairRanks[0] => 'jacks_or_better',
            default => 'high_card',
        };

        return [
            'category' => $category,
            'label' => self::LABELS[$category],
            'rank_values' => $ranks,
            'tiebreaker' => array_keys($counts),
        ];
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
        if (5 !== count($uniqueRanks)) {
            return null;
        }

        if ([14, 5, 4, 3, 2] === $uniqueRanks) {
            return 5;
        }

        for ($index = 1; $index < 5; $index++) {
            if ($uniqueRanks[$index - 1] - 1 !== $uniqueRanks[$index]) {
                return null;
            }
        }

        return $uniqueRanks[0];
    }
}
