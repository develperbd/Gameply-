<?php

declare(strict_types=1);

namespace Gameply\BaccaratRoyale\Tests\Unit;

use Gameply\BaccaratRoyale\Domain\BaccaratShoe;
use PHPUnit\Framework\TestCase;

final class BaccaratShoeTest extends TestCase
{
    public function test_eight_deck_shoe_contains_416_cards_and_unique_deck_card_ids(): void
    {
        $shoe = BaccaratShoe::shuffled();
        $identifiers = array_map(
            static fn (array $card): string => $card['deck'].'-'.$card['rank'].'-'.$card['suit'],
            $shoe,
        );

        $this->assertCount(416, $shoe);
        $this->assertCount(416, array_unique($identifiers));
    }

    public function test_shoe_commitment_is_deterministic(): void
    {
        $shoe = BaccaratShoe::shuffled();

        $this->assertSame(BaccaratShoe::commitment($shoe), BaccaratShoe::commitment($shoe));
    }

    public function test_draw_returns_card_at_requested_position(): void
    {
        $shoe = BaccaratShoe::shuffled();

        $this->assertSame($shoe[7], BaccaratShoe::draw($shoe, 7));
    }

    public function test_draw_rejects_exhausted_shoe(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        BaccaratShoe::draw([], 0);
    }
}
