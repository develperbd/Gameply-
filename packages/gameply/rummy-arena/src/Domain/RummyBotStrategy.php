<?php

declare(strict_types=1);

namespace Gameply\RummyArena\Domain;

final class RummyBotStrategy
{
    public static function chooseDrawSource(array $hand, ?array $stockTop, ?array $discardTop, string $wildRank, string $seed): string
    {
        if ($stockTop === null) {
            return 'discard';
        }

        if ($discardTop === null) {
            return 'stock';
        }

        $stockScore = RummyGroupValidator::potentialScore([...$hand, $stockTop], $wildRank);
        $discardScore = RummyGroupValidator::potentialScore([...$hand, $discardTop], $wildRank);

        if ($stockScore !== $discardScore) {
            return $discardScore > $stockScore ? 'discard' : 'stock';
        }

        return (hexdec(substr(hash('sha256', $seed.'|draw-source'), 0, 8)) % 2) === 0 ? 'stock' : 'discard';
    }

    public static function chooseDiscard(array $hand, string $wildRank, string $seed, ?string $protectedCardId = null): array
    {
        $choices = [];

        foreach ($hand as $card) {
            if ($card['id'] === $protectedCardId) {
                continue;
            }

            $candidate = array_values(array_filter(
                $hand,
                static fn (array $other): bool => $other['id'] !== $card['id'],
            ));
            $choices[] = [
                'card' => $card,
                'score' => RummyGroupValidator::potentialScore($candidate, $wildRank),
                'tie' => hash('sha256', $seed.'|discard|'.$card['id']),
            ];
        }

        usort($choices, static fn (array $left, array $right): int => ($right['score'] <=> $left['score']) ?: ($left['tie'] <=> $right['tie']));

        return $choices[0]['card'];
    }
}
