<?php

declare(strict_types=1);

namespace Gameply\BaccaratRoyale\Domain;

use InvalidArgumentException;

final class BaccaratShoe
{
    private const SUITS = ['clubs', 'diamonds', 'hearts', 'spades'];

    private const RANKS = ['A', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K'];

    public static function shuffled(): array
    {
        $cards = [];

        for ($deck = 0; $deck < 8; $deck++) {
            foreach (self::SUITS as $suit) {
                foreach (self::RANKS as $rank) {
                    $cards[] = ['deck' => $deck, 'rank' => $rank, 'suit' => $suit];
                }
            }
        }

        for ($index = count($cards) - 1; $index > 0; $index--) {
            $swap = random_int(0, $index);
            [$cards[$index], $cards[$swap]] = [$cards[$swap], $cards[$index]];
        }

        return $cards;
    }

    public static function draw(array $shoe, int $index): array
    {
        if (array_key_exists($index, $shoe) === false) {
            throw new InvalidArgumentException('The baccarat shoe is exhausted.');
        }

        return $shoe[$index];
    }

    public static function commitment(array $shoe): string
    {
        return hash('sha256', json_encode($shoe, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }
}
