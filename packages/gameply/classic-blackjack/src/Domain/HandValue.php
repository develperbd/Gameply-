<?php

declare(strict_types=1);

namespace Gameply\ClassicBlackjack\Domain;

final class HandValue
{
    public static function calculate(array $cards): array
    {
        $total = 0;
        $aces = 0;

        foreach ($cards as $card) {
            $rank = $card['rank'];

            if ($rank === 'A') {
                $total += 11;
                $aces++;

                continue;
            }

            $total += in_array($rank, ['J', 'Q', 'K'], true) ? 10 : (int) $rank;
        }

        while ($total > 21 && $aces > 0) {
            $total -= 10;
            $aces--;
        }

        return [
            'total' => $total,
            'soft' => $aces > 0,
            'bust' => $total > 21,
            'blackjack' => count($cards) === 2 && $total === 21,
        ];
    }
}
