<?php

declare(strict_types=1);

namespace Gameply\RummyArena\Domain;

use InvalidArgumentException;

final class RummyGroupValidator
{
    private const SUITS = ['clubs', 'diamonds', 'hearts', 'spades'];

    private const RANKS = [2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14];

    public static function analyze(array $cards, string $wildRank): array
    {
        if (in_array($wildRank, ['2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K', 'A'], true) === false) {
            throw new InvalidArgumentException('Rummy wild rank is invalid.');
        }

        if (count($cards) !== 13) {
            throw new InvalidArgumentException('A Rummy declaration must contain exactly thirteen cards.');
        }

        self::validateCards($cards);
        $groups = self::candidateGroups($cards, $wildRank);
        $totalMask = (1 << count($cards)) - 1;
        $byCard = [];

        foreach ($groups as $group) {
            for ($index = 0; $index < count($cards); $index++) {
                if (($group['mask'] & (1 << $index)) !== 0) {
                    $byCard[$index][] = $group;
                }
            }
        }

        $memo = [];
        $partition = self::findPartition(0, 0, 0, $totalMask, $byCard, $memo);

        return [
            'valid' => $partition !== null,
            'groups' => $partition ?? [],
            'pure_sequences' => count(array_filter(
                $partition ?? [],
                static fn (array $group): bool => $group['type'] === 'pure_sequence',
            )),
            'sequences' => count(array_filter(
                $partition ?? [],
                static fn (array $group): bool => in_array($group['type'], ['pure_sequence', 'impure_sequence'], true),
            )),
        ];
    }

    public static function potentialScore(array $cards, string $wildRank): int
    {
        if (in_array($wildRank, ['2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K', 'A'], true) === false) {
            throw new InvalidArgumentException('Rummy wild rank is invalid.');
        }

        if (count($cards) < 3 || count($cards) > 14) {
            throw new InvalidArgumentException('Rummy hand potential requires three to fourteen cards.');
        }

        self::validateCards($cards);
        $groups = self::candidateGroups($cards, $wildRank);
        $byCard = [];

        foreach ($groups as $group) {
            for ($index = 0; $index < count($cards); $index++) {
                if (($group['mask'] & (1 << $index)) !== 0) {
                    $byCard[$index][] = $group;
                }
            }
        }

        $totalMask = (1 << count($cards)) - 1;
        $memo = [];

        return self::bestScore(0, 0, $totalMask, $byCard, $cards, $memo);
    }

    private static function validateCards(array $cards): void
    {
        $ids = [];

        foreach ($cards as $card) {
            if (is_array($card) === false
                || ! isset($card['id'], $card['kind'])
                || is_string($card['id']) === false
                || $card['id'] === '') {
                throw new InvalidArgumentException('Rummy hand contains an invalid card identity.');
            }

            if (isset($ids[$card['id']])) {
                throw new InvalidArgumentException('A Rummy hand cannot contain the same physical card twice.');
            }

            $ids[$card['id']] = true;

            if ($card['kind'] === 'joker') {
                continue;
            }

            if (($card['kind'] ?? null) !== 'card'
                || ! in_array($card['suit'] ?? null, self::SUITS, true)
                || ! in_array($card['rank'] ?? null, ['2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K', 'A'], true)) {
                throw new InvalidArgumentException('Rummy hand contains an invalid standard card.');
            }
        }
    }

    private static function candidateGroups(array $cards, string $wildRank): array
    {
        $groups = [];
        $count = count($cards);
        $limit = 1 << $count;

        for ($mask = 0; $mask < $limit; $mask++) {
            $size = self::bitCount($mask);

            if ($size < 3 || $size > 13) {
                continue;
            }

            $subset = [];

            for ($index = 0; $index < $count; $index++) {
                if (($mask & (1 << $index)) !== 0) {
                    $subset[] = $cards[$index];
                }
            }

            foreach (self::classify($subset, $wildRank) as $type) {
                $groups[] = [
                    'mask' => $mask,
                    'type' => $type,
                    'card_count' => $size,
                ];
            }
        }

        return $groups;
    }

    private static function classify(array $cards, string $wildRank): array
    {
        $wilds = [];
        $natural = [];

        foreach ($cards as $card) {
            if ($card['kind'] === 'joker' || ($card['rank'] ?? null) === $wildRank) {
                $wilds[] = $card;
            } else {
                $natural[] = $card;
            }
        }

        if ($natural === []) {
            return [];
        }

        $types = [];
        $naturalRanks = array_map(
            static fn (array $card): int => RummyDeck::rankValue($card['rank']),
            $natural,
        );
        $naturalSuits = array_values(array_unique(array_column($natural, 'suit')));
        $uniqueRanks = array_values(array_unique($naturalRanks));

        if (count($naturalSuits) === 1 && count($uniqueRanks) === count($naturalRanks)) {
            $sequenceLength = count($cards);
            $naturalRankSet = $naturalRanks;

            foreach (self::sequenceRuns($sequenceLength) as $run) {
                if (array_diff($naturalRankSet, $run) === []) {
                    $types[] = $wilds === [] ? 'pure_sequence' : 'impure_sequence';
                    break;
                }
            }
        }

        $size = count($cards);

        if ($size >= 3 && $size <= 4) {
            $sameRank = count(array_unique($naturalRanks)) === 1;
            $uniqueSuits = count(array_unique(array_column($natural, 'suit'))) === count($natural);
            if ($sameRank && $uniqueSuits && count($natural) <= 4) {
                $types[] = 'set';
            }
        }

        return array_values(array_unique($types));
    }

    private static function sequenceRuns(int $length): array
    {
        $runs = [];

        for ($start = 2; $start + $length - 1 <= 14; $start++) {
            $runs[] = range($start, $start + $length - 1);
        }

        if ($length >= 3 && $length <= 13) {
            $runs[] = [14, ...range(2, $length)];
        }

        return $runs;
    }

    private static function findPartition(
        int $usedMask,
        int $sequenceCount,
        int $pureCount,
        int $totalMask,
        array $byCard,
        array &$memo,
    ): ?array {
        if ($usedMask === $totalMask) {
            return $sequenceCount >= 2 && $pureCount >= 1 ? [] : null;
        }

        $key = $usedMask.':'.min(2, $sequenceCount).':'.min(1, $pureCount);

        if (array_key_exists($key, $memo)) {
            return $memo[$key];
        }

        $first = self::firstUnsetBit($usedMask, $totalMask);
        foreach ($byCard[$first] ?? [] as $group) {
            if (($group['mask'] & $usedMask) !== 0) {
                continue;
            }

            $isSequence = in_array($group['type'], ['pure_sequence', 'impure_sequence'], true);
            $isPure = $group['type'] === 'pure_sequence';
            $next = self::findPartition(
                $usedMask | $group['mask'],
                $sequenceCount + ($isSequence ? 1 : 0),
                $pureCount + ($isPure ? 1 : 0),
                $totalMask,
                $byCard,
                $memo,
            );

            if ($next !== null) {
                return $memo[$key] = [$group, ...$next];
            }
        }

        return $memo[$key] = null;
    }

    private static function bestScore(
        int $processedMask,
        int $groupedMask,
        int $totalMask,
        array $byCard,
        array $cards,
        array &$memo,
    ): int {
        if ($processedMask === $totalMask) {
            return -self::deadwoodPenalty($groupedMask, $totalMask, $cards);
        }

        $key = $processedMask.':'.$groupedMask;

        if (array_key_exists($key, $memo)) {
            return $memo[$key];
        }

        $first = self::firstUnsetBit($processedMask, $totalMask);
        $bit = 1 << $first;
        $score = self::bestScore(
            $processedMask | $bit,
            $groupedMask,
            $totalMask,
            $byCard,
            $cards,
            $memo,
        );

        foreach ($byCard[$first] ?? [] as $group) {
            if (($group['mask'] & $processedMask) !== 0) {
                continue;
            }

            $bonus = match ($group['type']) {
                'pure_sequence' => 30,
                'impure_sequence' => 15,
                'set' => 10,
                default => 0,
            };
            $groupScore = ($group['card_count'] * 100) + $bonus;
            $score = max($score, $groupScore + self::bestScore(
                $processedMask | $group['mask'],
                $groupedMask | $group['mask'],
                $totalMask,
                $byCard,
                $cards,
                $memo,
            ));
        }

        return $memo[$key] = $score;
    }

    private static function deadwoodPenalty(int $usedMask, int $totalMask, array $cards): int
    {
        $penalty = 0;

        for ($index = 0; $index < count($cards); $index++) {
            if (($usedMask & (1 << $index)) === 0) {
                $card = $cards[$index];
                if ($card['kind'] === 'card' && ($card['rank'] ?? null) !== null) {
                    $penalty += min(10, RummyDeck::rankValue($card['rank']));
                }
            }
        }

        return $penalty;
    }

    private static function firstUnsetBit(int $usedMask, int $totalMask): ?int
    {
        for ($index = 0; $index < 14; $index++) {
            $bit = 1 << $index;
            if (($totalMask & $bit) !== 0 && ($usedMask & $bit) === 0) {
                return $index;
            }
        }

        return null;
    }

    private static function bitCount(int $mask): int
    {
        $count = 0;
        while ($mask > 0) {
            $count += $mask & 1;
            $mask >>= 1;
        }

        return $count;
    }
}
