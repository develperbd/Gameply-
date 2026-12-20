<?php

declare(strict_types=1);

namespace Gameply\ClassicBlackjack\Tests\Unit;

use Gameply\ClassicBlackjack\Domain\Deck;
use PHPUnit\Framework\TestCase;

final class DeckTest extends TestCase
{
    public function test_shuffled_deck_contains_52_unique_cards(): void
    {
        $deck = Deck::shuffled();
        $identifiers = array_map(static fn (array $card): string => $card['rank'].'-'.$card['suit'], $deck);

        $this->assertCount(52, $deck);
        $this->assertCount(52, array_unique($identifiers));
    }

    public function test_commitment_is_deterministic_for_the_same_deck(): void
    {
        $deck = Deck::shuffled();

        $this->assertSame(Deck::commitment($deck), Deck::commitment($deck));
    }

    public function test_draw_returns_the_card_at_the_requested_index(): void
    {
        $deck = Deck::shuffled();

        $this->assertSame($deck[4], Deck::draw($deck, 4));
    }

    public function test_draw_rejects_an_exhausted_deck(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Deck::draw([], 0);
    }
}
