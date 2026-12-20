<?php

declare(strict_types=1);

namespace Gameply\RummyArena\Tests\Unit;

use Gameply\RummyArena\Domain\RummyBotStrategy;
use PHPUnit\Framework\TestCase;

final class RummyBotStrategyTest extends TestCase
{
    public function test_bot_discard_choice_is_deterministic_and_respects_protected_card(): void
    {
        $hand = [
            $this->card('3c', '3', 'clubs'),
            $this->card('4c', '4', 'clubs'),
            $this->card('5c', '5', 'clubs'),
            $this->card('9d', '9', 'diamonds'),
            $this->card('9h', '9', 'hearts'),
            $this->card('9s', '9', 'spades'),
            $this->card('2s', '2', 'spades'),
            $this->card('6d', '6', 'diamonds'),
            $this->card('8h', '8', 'hearts'),
            $this->card('10c', '10', 'clubs'),
            $this->card('Jd', 'J', 'diamonds'),
            $this->card('Kh', 'K', 'hearts'),
            $this->card('As', 'A', 'spades'),
            $this->joker('wild'),
        ];

        $first = RummyBotStrategy::chooseDiscard($hand, 'Q', 'fixed-seed', 'wild');
        $second = RummyBotStrategy::chooseDiscard($hand, 'Q', 'fixed-seed', 'wild');

        $this->assertSame($first['id'], $second['id']);
        $this->assertNotSame('wild', $first['id']);
    }

    public function test_bot_draw_source_uses_only_legal_sources_and_is_deterministic(): void
    {
        $hand = [
            $this->card('3c', '3', 'clubs'),
            $this->card('4c', '4', 'clubs'),
            $this->card('5c', '5', 'clubs'),
            $this->card('9d', '9', 'diamonds'),
            $this->card('9h', '9', 'hearts'),
            $this->card('2s', '2', 'spades'),
            $this->card('6d', '6', 'diamonds'),
            $this->card('8h', '8', 'hearts'),
            $this->card('10c', '10', 'clubs'),
            $this->card('Jd', 'J', 'diamonds'),
            $this->card('Kh', 'K', 'hearts'),
            $this->card('As', 'A', 'spades'),
            $this->joker('wild'),
        ];
        $stock = $this->card('stock', '6', 'clubs');
        $discard = $this->card('discard', '6', 'hearts');

        $first = RummyBotStrategy::chooseDrawSource($hand, $stock, $discard, 'Q', 'fixed-seed');
        $second = RummyBotStrategy::chooseDrawSource($hand, $stock, $discard, 'Q', 'fixed-seed');

        $this->assertSame($first, $second);
        $this->assertContains($first, ['stock', 'discard']);
        $this->assertSame('discard', RummyBotStrategy::chooseDrawSource($hand, null, $discard, 'Q', 'fixed-seed'));
    }

    private function card(string $id, string $rank, string $suit): array
    {
        return ['id' => $id, 'kind' => 'card', 'copy' => 1, 'rank' => $rank, 'suit' => $suit];
    }

    private function joker(string $id): array
    {
        return ['id' => $id, 'kind' => 'joker', 'copy' => 1, 'rank' => null, 'suit' => null];
    }
}
