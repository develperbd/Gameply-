<?php

declare(strict_types=1);

namespace Gameply\ClassicBlackjack\Domain;

final class BlackjackRules
{
    public static function dealerShouldHit(array $cards): bool
    {
        return HandValue::calculate($cards)['total'] < 17;
    }

    public static function result(array $playerCards, array $dealerCards): string
    {
        $player = HandValue::calculate($playerCards);
        $dealer = HandValue::calculate($dealerCards);

        if ($player['bust']) {
            return 'loss';
        }

        if ($player['blackjack'] && $dealer['blackjack']) {
            return 'push';
        }

        if ($player['blackjack']) {
            return 'natural';
        }

        if ($dealer['bust']) {
            return 'win';
        }

        if ($dealer['blackjack']) {
            return 'loss';
        }

        if ($player['total'] > $dealer['total']) {
            return 'win';
        }

        if ($player['total'] < $dealer['total']) {
            return 'loss';
        }

        return 'push';
    }
}
