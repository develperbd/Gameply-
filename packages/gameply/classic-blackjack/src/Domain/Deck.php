<?php

declare(strict_types=1);

namespace Gameply\ClassicBlackjack\Domain;

use InvalidArgumentException;

final class Deck
{
    private const SUITS = ['clubs', 'diamonds', 'hearts', 'spades'];

    private const RANKS = ['A', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K'];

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

    public static function draw(array $cards, int $index): array
    {
        if (! array_key_exists($index, $cards)) {
            throw new InvalidArgumentException('The deck is exhausted.');
        }

        return $cards[$index];
    }

    public static function commitment(array $cards): string
    {
        return hash('sha256', json_encode($cards, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }
}
