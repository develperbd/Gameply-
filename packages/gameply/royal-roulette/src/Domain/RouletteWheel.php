<?php

declare(strict_types=1);

namespace Gameply\RoyalRoulette\Domain;

final class RouletteWheel
{
    public const ORDER = [0, 32, 15, 19, 4, 21, 2, 25, 17, 34, 6, 27, 13, 36, 11, 30, 8, 23, 10, 5, 24, 16, 33, 1, 20, 14, 31, 9, 22, 18, 29, 7, 28, 12, 35, 3, 26];
    
    public const RED = [1, 3, 5, 7, 9, 12, 14, 16, 18, 19, 21, 23, 25, 27, 30, 32, 34, 36];

    public static function color(int $number): string
    {
        self::assertNumber($number);
        return $number === 0 ? 'green' : (in_array($number, self::RED, true) ? 'red' : 'black');
    }

    public static function matches(array $selection, int $result): bool
    {
        self::assertNumber($result);
        return match ($selection['type'] ?? null) {
            'number' => (int) ($selection['value'] ?? -1) === $result,
            'color' => $result !== 0 && ($selection['value'] ?? null) === self::color($result),
            'parity' => $result !== 0 && ($selection['value'] ?? null) === ($result % 2 === 0 ? 'even' : 'odd'),
            'range' => $result !== 0 && ($selection['value'] ?? null) === ($result <= 18 ? 'low' : 'high'),
            'dozen' => $result !== 0 && (int) ($selection['value'] ?? 0) === (int) ceil($result / 12),
            'column' => $result !== 0 && (int) ($selection['value'] ?? 0) === (($result - 1) % 3) + 1,
            default => false,
        };
    }

    public static function assertNumber(int $number): void
    {
        if ($number < 0 || $number > 36) {
            throw new \InvalidArgumentException('Roulette number must be between 0 and 36.');
        }
    }
}
