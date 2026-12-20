<?php

declare(strict_types=1);

namespace Gameply\ThreeCardPoker\Tests\Unit;

use Gameply\ThreeCardPoker\Domain\PokerDeck;
use PHPUnit\Framework\TestCase;

final class PokerDeckTest extends TestCase
{
    public function test_deck_contains_52_unique_cards(): void
    {
        $deck = PokerDeck::shuffled();
        $identifiers = array_map(static fn (array $card): string => $card['rank'].'-'.$card['suit'], $deck);

        $this->assertCount(52, $deck);
        $this->assertCount(52, array_unique($identifiers));
    }

    public function test_deck_commitment_is_deterministic(): void
    {
        $deck = PokerDeck::shuffled();

        $this->assertSame(PokerDeck::commitment($deck), PokerDeck::commitment($deck));
        $this->assertSame(64, strlen(PokerDeck::commitment($deck)));
    }
}
