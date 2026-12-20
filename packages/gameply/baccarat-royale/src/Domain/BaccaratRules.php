<?php

declare(strict_types=1);

namespace Gameply\BaccaratRoyale\Domain;

final class BaccaratRules
{
    public static function hasNatural(array $playerCards, array $bankerCards): bool
    {
        return in_array(BaccaratHandValue::total($playerCards), [8, 9], true)
            || in_array(BaccaratHandValue::total($bankerCards), [8, 9], true);
    }

    public static function playerShouldDraw(int $playerTotal): bool
    {
        return $playerTotal <= 5;
    }

    public static function bankerShouldDraw(int $bankerTotal, ?int $playerThirdCardValue): bool
    {
        if ($playerThirdCardValue === null) {
            return $bankerTotal <= 5;
        }

        return match ($bankerTotal) {
            0, 1, 2 => true,
            3 => $playerThirdCardValue !== 8,
            4 => $playerThirdCardValue >= 2 && $playerThirdCardValue <= 7,
            5 => $playerThirdCardValue >= 4 && $playerThirdCardValue <= 7,
            6 => $playerThirdCardValue >= 6 && $playerThirdCardValue <= 7,
            default => false,
        };
    }

    public static function outcome(int $playerTotal, int $bankerTotal): string
    {
        return match (true) {
            $playerTotal > $bankerTotal => 'player',
            $bankerTotal > $playerTotal => 'banker',
            default => 'tie',
        };
    }
}
