<?php

declare(strict_types=1);

namespace Gameply\BaccaratRoyale\Domain;

final class BaccaratHandValue
{
    public static function cardValue(array $card): int
    {
        return match ($card['rank']) {
            'A' => 1,
            '10', 'J', 'Q', 'K' => 0,
            default => (int) $card['rank'],
        };
    }

    public static function total(array $cards): int
    {
        return array_sum(array_map(self::cardValue(...), $cards)) % 10;
    }
}
