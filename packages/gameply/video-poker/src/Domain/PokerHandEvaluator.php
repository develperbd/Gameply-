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
        if (count($cards) !== 5) {
            throw new \InvalidArgumentException('A poker hand must contain exactly five cards.');
        }

        $ranks = array_map(self::rankValue(...), array_column($cards, 'rank'));
        rsort($ranks);
        $counts = array_count_values($ranks);
        arsort($counts);
        $frequencies = array_values($counts);
        $uniqueRanks = array_values(array_unique($ranks));
        rsort($uniqueRanks);

        $flush = count(array_unique(array_column($cards, 'suit'))) === 1;
        $straightHigh = self::straightHigh($uniqueRanks);
        $straight = $straightHigh !== null;
        $pairRanks = array_keys(array_filter($counts, static fn (int $count): bool => $count === 2));
        rsort($pairRanks);

        $category = match (true) {
            $flush && $straight && $straightHigh === 14 && $uniqueRanks === [14, 13, 12, 11, 10] => 'royal_flush',
            $flush && $straight => 'straight_flush',
            $frequencies === [4, 1] => 'four_of_a_kind',
            $frequencies === [3, 2] => 'full_house',
            $flush => 'flush',
            $straight => 'straight',
            $frequencies === [3, 1, 1] => 'three_of_a_kind',
            $frequencies === [2, 2, 1] => 'two_pair',
            $frequencies === [2, 1, 1, 1] && $pairRanks[0] >= 11 => 'jacks_or_better',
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
        if (count($uniqueRanks) !== 5) {
            return null;
        }

        if ($uniqueRanks === [14, 5, 4, 3, 2]) {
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
