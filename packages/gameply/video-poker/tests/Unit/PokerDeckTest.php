<?php

declare(strict_types=1);

namespace Gameply\VideoPoker\Tests\Unit;

use Gameply\VideoPoker\Domain\PokerDeck;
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

    public function test_commitment_is_deterministic(): void
    {
        $deck = PokerDeck::shuffled();

        $this->assertSame(PokerDeck::commitment($deck), PokerDeck::commitment($deck));
    }
}
