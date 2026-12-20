<?php

declare(strict_types=1);

namespace Gameply\ThreeCardPoker\Domain;

use InvalidArgumentException;

final class PokerDeck
{
    private const SUITS = ['clubs', 'diamonds', 'hearts', 'spades'];

    private const RANKS = ['2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K', 'A'];

    public static function shuffled(): array
    {
        $cards = [];

        foreach (self::SUITS as $suit) {
            foreach (self::RANKS as $rank) {
                $cards[] = ['rank' => $rank, 'suit' => $suit];
            }
        }

        for ($index = count($cards) - 1; $index > 0; $index--) {
            $swap = random_int(0, $index);
            [$cards[$index], $cards[$swap]] = [$cards[$swap], $cards[$index]];
        }

        return $cards;
    }

    public static function commitment(array $deck): string
    {
        return hash('sha256', json_encode($deck, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    public static function draw(array $deck, int $index): array
    {
        if (array_key_exists($index, $deck) === false) {
            throw new InvalidArgumentException('The Three Card Poker deck is exhausted.');
        }

        return $deck[$index];
    }
}
