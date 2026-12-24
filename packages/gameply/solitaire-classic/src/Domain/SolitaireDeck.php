<?php

declare(strict_types=1);

namespace Gameply\SolitaireClassic\Domain;

final class SolitaireDeck
{
    private const SUITS = ['clubs', 'diamonds', 'hearts', 'spades'];

    private const RANKS = [
        1 => 'A', 2 => '2', 3 => '3', 4 => '4', 5 => '5', 6 => '6',
        7 => '7', 8 => '8', 9 => '9', 10 => '10', 11 => 'J', 12 => 'Q', 13 => 'K',
    ];

    public static function ordered(): array
    {
        $cards = [];

        foreach (self::SUITS as $suit) {
            foreach (self::RANKS as $value => $rank) {
                $cards[] = [
                    'id' => $suit.'-'.$rank,
                    'rank' => $value,
                    'rank_label' => $rank,
                    'suit' => $suit,
                    'color' => in_array($suit, ['hearts', 'diamonds'], true) ? 'red' : 'black',
                ];
            }
        }

        return $cards;
    }

    public static function shuffled(): array
    {
        $cards = self::ordered();

        for ($index = count($cards) - 1; $index > 0; $index--) {
            $swap = random_int(0, $index);
            [$cards[$index], $cards[$swap]] = [$cards[$swap], $cards[$index]];
        }

        return $cards;
    }

    public static function commitment(string $gameUuid, string $nonceHex, array $deck): string
    {
        $identities = array_map(
            static fn (array $card): string => $card['id'],
            $deck,
        );

        return hash('sha256', implode('|', [
            'gameply.solitaire-classic.v1',
            $gameUuid,
            $nonceHex,
            ...$identities,
        ]));
    }
}
