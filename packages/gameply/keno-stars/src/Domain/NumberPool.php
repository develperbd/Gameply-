<?php

declare(strict_types=1);

namespace Gameply\KenoStars\Domain;

final class NumberPool
{
    public static function values(): array
    {
        return range(1, 80);
    }

    public static function shuffled(): array
    {
        $numbers = self::values();

        for ($index = count($numbers) - 1; $index > 0; $index--) {
            $swap = random_int(0, $index);
            [$numbers[$index], $numbers[$swap]] = [$numbers[$swap], $numbers[$index]];
        }

        return $numbers;
    }

    public static function commitment(string $uuid, string $nonceHex, array $draw): string
    {
        sort($draw);

        return hash('sha256', implode('|', [
            'gameply.keno-stars.v1',
            $uuid,
            $nonceHex,
            implode(',', $draw),
        ]));
    }
}
