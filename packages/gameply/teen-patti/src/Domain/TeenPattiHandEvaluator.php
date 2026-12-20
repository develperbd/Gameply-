<?php

declare(strict_types=1);

namespace Gameply\TeenPatti\Domain;

use InvalidArgumentException;

final class TeenPattiHandEvaluator
{
    private const SUITS = ['clubs', 'diamonds', 'hearts', 'spades'];

    private const RANKS = ['2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K', 'A'];

    public static function evaluate(array $cards): array
    {
        if (count($cards) !== 3) {
            throw new InvalidArgumentException('A Teen Patti hand must contain exactly three cards.');
        }

        $identities = [];
        $ranks = [];
        $suits = [];

        foreach ($cards as $card) {
            if (is_array($card) === false
                || in_array($card['rank'] ?? null, self::RANKS, true) === false
                || in_array($card['suit'] ?? null, self::SUITS, true) === false) {
                throw new InvalidArgumentException('Teen Patti hand contains an invalid card.');
            }

            $identity = $card['rank'].':'.$card['suit'];

            if (isset($identities[$identity])) {
                throw new InvalidArgumentException('A hand cannot contain duplicate cards.');
            }

            $identities[$identity] = true;
            $ranks[] = TeenPattiDeck::rankValue($card['rank']);
            $suits[] = $card['suit'];
        }

        rsort($ranks);
        $counts = array_count_values($ranks);
        $isTrail = count($counts) === 1;
        $isFlush = count(array_unique($suits)) === 1;
        $sequenceStrength = self::sequenceStrength($ranks);
        $isSequence = $sequenceStrength !== null;

        if ($isTrail) {
            return ['category' => 'trail', 'strength' => [6, $ranks[0]]];
        }

        if ($isSequence && $isFlush) {
            return ['category' => 'pure_sequence', 'strength' => [5, $sequenceStrength]];
        }

        if ($isSequence) {
            return ['category' => 'sequence', 'strength' => [4, $sequenceStrength]];
        }

        if ($isFlush) {
            return ['category' => 'color', 'strength' => [3, ...$ranks]];
        }

        if (count($counts) === 2) {
            arsort($counts);
            $pairRank = (int) array_key_first($counts);
            $kicker = (int) array_key_last($counts);

            return ['category' => 'pair', 'strength' => [2, $pairRank, $kicker]];
        }

        return ['category' => 'high_card', 'strength' => [1, ...$ranks]];
    }

    private static function sequenceStrength(array $ranks): ?int
    {
        if ($ranks === [14, 13, 12]) {
            return 14;
        }

        if ($ranks === [14, 3, 2]) {
            return 13;
        }

        if (count(array_unique($ranks)) === 3 && $ranks[0] - $ranks[2] === 2) {
            return $ranks[0] - 1;
        }

        return null;
    }
}
