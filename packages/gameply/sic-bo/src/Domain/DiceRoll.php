<?php

declare(strict_types=1);

namespace Gameply\SicBo\Domain;

final class DiceRoll
{
    public static function generate(): array
    {
        return [
            random_int(1, 6),
            random_int(1, 6),
            random_int(1, 6),
        ];
    }

    public static function commitment(string $uuid, string $nonceHex, array $dice): string
    {
        $payload = implode('|', [
            'gameply.sic-bo.v1',
            $uuid,
            $nonceHex,
            implode(',', $dice),
        ]);

        return hash('sha256', $payload);
    }

    public static function sum(array $dice): int
    {
        return array_sum($dice);
    }

    public static function isTriple(array $dice): bool
    {
        return count($dice) === 3 && count(array_unique($dice)) === 1;
    }
}
