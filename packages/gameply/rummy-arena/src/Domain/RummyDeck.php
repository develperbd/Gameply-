<?php

declare(strict_types=1);

namespace Gameply\RummyArena\Domain;

final class RummyDeck
{
    private const SUITS = ['clubs', 'diamonds', 'hearts', 'spades'];

    private const RANKS = ['2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K', 'A'];

    public static function shuffled(): array
    {
        $cards = [];

        foreach ([1, 2] as $copy) {
            foreach (self::SUITS as $suit) {
                foreach (self::RANKS as $rank) {
                    $cards[] = [
                        'id' => 'd'.$copy.'-'.$rank.'-'.$suit,
                        'kind' => 'card',
                        'copy' => $copy,
                        'rank' => $rank,
                        'suit' => $suit,
                    ];
                }
            }
        }

        foreach ([1, 2, 3, 4] as $joker) {
            $cards[] = [
                'id' => 'joker-'.$joker,
                'kind' => 'joker',
                'copy' => $joker <= 2 ? 1 : 2,
                'rank' => null,
                'suit' => null,
            ];
        }

        for ($index = count($cards) - 1; $index > 0; $index--) {
            $swap = random_int(0, $index);
            [$cards[$index], $cards[$swap]] = [$cards[$swap], $cards[$index]];
        }

        return $cards;
    }

    public static function shuffle(array $cards): array
    {
        for ($index = count($cards) - 1; $index > 0; $index--) {
            $swap = random_int(0, $index);
            [$cards[$index], $cards[$swap]] = [$cards[$swap], $cards[$index]];
        }

        return array_values($cards);
    }

    public static function rankValue(string $rank): int
    {
        return match ($rank) {
            'J' => 11,
            'Q' => 12,
            'K' => 13,
            'A' => 14,
            default => (int) $rank,
        };
    }

    public static function identity(array $card): string
    {
        return (string) $card['id'];
    }

    public static function commitment(
        string $uuid,
        string $nonceHex,
        array $deck,
        array $wildIndicator,
        array $initialDiscard,
    ): string {
        $identities = array_map(self::identity(...), $deck);

        return hash('sha256', implode('|', [
            'gameply.rummy-arena.v1',
            $uuid,
            $nonceHex,
            self::identity($wildIndicator),
            self::identity($initialDiscard),
            ...$identities,
        ]));
    }
}
