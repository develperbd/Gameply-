<?php

declare(strict_types=1);

namespace Gameply\DragonTiger\Domain;

final class DragonTigerResult
{
    public static function winner(array $dragonCard, array $tigerCard): string
    {
        $dragonRank = CardDeck::rankValue($dragonCard['rank']);
        $tigerRank = CardDeck::rankValue($tigerCard['rank']);

        return match (true) {
            $dragonRank > $tigerRank => 'dragon',
            $tigerRank > $dragonRank => 'tiger',
            default => 'tie',
        };
    }
}
