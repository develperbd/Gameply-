<?php

declare(strict_types=1);

namespace Gameply\DragonTiger\Domain;

final class CardDeck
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

    public static function commitment(string $uuid, string $nonceHex, array $dragonCard, array $tigerCard): string
    {
        $payload = implode('|', [
            'gameply.dragon-tiger.v1',
            $uuid,
            $nonceHex,
            $dragonCard['rank'].':'.$dragonCard['suit'],
            $tigerCard['rank'].':'.$tigerCard['suit'],
        ]);

        return hash('sha256', $payload);
    }
}
