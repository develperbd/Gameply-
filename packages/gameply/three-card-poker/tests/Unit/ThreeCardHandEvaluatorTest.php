<?php

declare(strict_types=1);

namespace Gameply\ThreeCardPoker\Tests\Unit;

use Gameply\ThreeCardPoker\Domain\DealerQualification;
use Gameply\ThreeCardPoker\Domain\ThreeCardHandEvaluator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ThreeCardHandEvaluatorTest extends TestCase
{
    #[DataProvider('rankedHands')]
    public function test_three_card_hand_categories(array $cards, string $category): void
    {
        $this->assertSame($category, ThreeCardHandEvaluator::evaluate($cards)['category']);
    }

    public static function rankedHands(): array
    {
        return [
            'straight flush' => [[['rank' => 'Q', 'suit' => 'hearts'], ['rank' => 'K', 'suit' => 'hearts'], ['rank' => 'A', 'suit' => 'hearts']], 'straight_flush'],
            'three of a kind' => [[['rank' => '9', 'suit' => 'clubs'], ['rank' => '9', 'suit' => 'diamonds'], ['rank' => '9', 'suit' => 'hearts']], 'three_of_a_kind'],
            'ace high straight' => [[['rank' => 'Q', 'suit' => 'clubs'], ['rank' => 'K', 'suit' => 'diamonds'], ['rank' => 'A', 'suit' => 'hearts']], 'straight'],
            'ace low straight' => [[['rank' => 'A', 'suit' => 'clubs'], ['rank' => '2', 'suit' => 'diamonds'], ['rank' => '3', 'suit' => 'hearts']], 'straight'],
            'flush' => [[['rank' => '2', 'suit' => 'spades'], ['rank' => '8', 'suit' => 'spades'], ['rank' => 'K', 'suit' => 'spades']], 'flush'],
            'one pair' => [[['rank' => 'A', 'suit' => 'clubs'], ['rank' => 'A', 'suit' => 'diamonds'], ['rank' => '4', 'suit' => 'hearts']], 'one_pair'],
            'high card' => [[['rank' => 'J', 'suit' => 'clubs'], ['rank' => '8', 'suit' => 'diamonds'], ['rank' => '4', 'suit' => 'hearts']], 'high_card'],
        ];
    }

    public function test_straight_ranks_above_flush(): void
    {
        $straight = ThreeCardHandEvaluator::evaluate([
            ['rank' => 'Q', 'suit' => 'clubs'],
            ['rank' => 'K', 'suit' => 'diamonds'],
            ['rank' => 'A', 'suit' => 'hearts'],
        ]);
        $flush = ThreeCardHandEvaluator::evaluate([
            ['rank' => '2', 'suit' => 'spades'],
            ['rank' => '8', 'suit' => 'spades'],
            ['rank' => 'K', 'suit' => 'spades'],
        ]);

        $this->assertGreaterThan(0, ThreeCardHandEvaluator::compare($straight, $flush));
    }

    public function test_dealer_qualifies_at_queen_high_but_not_jack_high(): void
    {
        $queenHigh = ThreeCardHandEvaluator::evaluate([
            ['rank' => 'Q', 'suit' => 'clubs'],
            ['rank' => '8', 'suit' => 'diamonds'],
            ['rank' => '4', 'suit' => 'hearts'],
        ]);
        $jackHigh = ThreeCardHandEvaluator::evaluate([
            ['rank' => 'J', 'suit' => 'clubs'],
            ['rank' => '8', 'suit' => 'diamonds'],
            ['rank' => '4', 'suit' => 'hearts'],
        ]);

        $this->assertTrue(DealerQualification::qualifies($queenHigh));
        $this->assertFalse(DealerQualification::qualifies($jackHigh));
    }

    public function test_duplicate_cards_are_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ThreeCardHandEvaluator::evaluate([
            ['rank' => 'A', 'suit' => 'clubs'],
            ['rank' => 'A', 'suit' => 'clubs'],
            ['rank' => '4', 'suit' => 'hearts'],
        ]);
    }
}
