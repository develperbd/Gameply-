<?php

declare(strict_types=1);

namespace Gameply\TeenPatti\Domain;

final class TeenPattiComparison
{
    public static function winner(array $playerHand, array $dealerHand): string
    {
        $playerStrength = $playerHand['strength'];
        $dealerStrength = $dealerHand['strength'];
        $length = max(count($playerStrength), count($dealerStrength));

        for ($index = 0; $index < $length; $index++) {
            $playerValue = $playerStrength[$index] ?? 0;
            $dealerValue = $dealerStrength[$index] ?? 0;

            if ($playerValue > $dealerValue) {
                return 'player';
            }

            if ($playerValue < $dealerValue) {
                return 'dealer';
            }
        }

        return 'tie';
    }
}
