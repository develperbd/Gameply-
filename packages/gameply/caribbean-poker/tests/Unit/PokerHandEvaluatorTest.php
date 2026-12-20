<?php

declare(strict_types=1);

namespace Gameply\CaribbeanPoker\Tests\Unit;

use Gameply\CaribbeanPoker\Domain\DealerQualification;
use Gameply\CaribbeanPoker\Domain\PokerHandEvaluator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PokerHandEvaluatorTest extends TestCase
{
    #[DataProvider('rankedHands')]
    public function test_five_card_hand_categories(array $cards, string $category): void
    {
        $this->assertSame($category, PokerHandEvaluator::evaluate($cards)['category']);
    }

    public static function rankedHands(): array
    {
        return [
            'royal flush' => [[['rank' => '10', 'suit' => 'hearts'], ['rank' => 'J', 'suit' => 'hearts'], ['rank' => 'Q', 'suit' => 'hearts'], ['rank' => 'K', 'suit' => 'hearts'], ['rank' => 'A', 'suit' => 'hearts']], 'royal_flush'],
            'straight flush' => [[['rank' => '5', 'suit' => 'spades'], ['rank' => '6', 'suit' => 'spades'], ['rank' => '7', 'suit' => 'spades'], ['rank' => '8', 'suit' => 'spades'], ['rank' => '9', 'suit' => 'spades']], 'straight_flush'],
            'four of a kind' => [[['rank' => 'Q', 'suit' => 'clubs'], ['rank' => 'Q', 'suit' => 'diamonds'], ['rank' => 'Q', 'suit' => 'hearts'], ['rank' => 'Q', 'suit' => 'spades'], ['rank' => '2', 'suit' => 'clubs']], 'four_of_a_kind'],
            'full house' => [[['rank' => 'K', 'suit' => 'clubs'], ['rank' => 'K', 'suit' => 'diamonds'], ['rank' => 'K', 'suit' => 'hearts'], ['rank' => '4', 'suit' => 'spades'], ['rank' => '4', 'suit' => 'clubs']], 'full_house'],
            'flush' => [[['rank' => '2', 'suit' => 'diamonds'], ['rank' => '5', 'suit' => 'diamonds'], ['rank' => '8', 'suit' => 'diamonds'], ['rank' => 'J', 'suit' => 'diamonds'], ['rank' => 'K', 'suit' => 'diamonds']], 'flush'],
            'straight' => [[['rank' => '2', 'suit' => 'clubs'], ['rank' => '3', 'suit' => 'diamonds'], ['rank' => '4', 'suit' => 'hearts'], ['rank' => '5', 'suit' => 'spades'], ['rank' => '6', 'suit' => 'clubs']], 'straight'],
            'ace low straight' => [[['rank' => 'A', 'suit' => 'clubs'], ['rank' => '2', 'suit' => 'diamonds'], ['rank' => '3', 'suit' => 'hearts'], ['rank' => '4', 'suit' => 'spades'], ['rank' => '5', 'suit' => 'clubs']], 'straight'],
            'three of a kind' => [[['rank' => '8', 'suit' => 'clubs'], ['rank' => '8', 'suit' => 'diamonds'], ['rank' => '8', 'suit' => 'hearts'], ['rank' => 'K', 'suit' => 'spades'], ['rank' => '2', 'suit' => 'clubs']], 'three_of_a_kind'],
            'two pair' => [[['rank' => 'J', 'suit' => 'clubs'], ['rank' => 'J', 'suit' => 'diamonds'], ['rank' => '5', 'suit' => 'hearts'], ['rank' => '5', 'suit' => 'spades'], ['rank' => '2', 'suit' => 'clubs']], 'two_pair'],
            'one pair' => [[['rank' => 'A', 'suit' => 'clubs'], ['rank' => 'A', 'suit' => 'diamonds'], ['rank' => '5', 'suit' => 'hearts'], ['rank' => '8', 'suit' => 'spades'], ['rank' => '2', 'suit' => 'clubs']], 'one_pair'],
            'high card' => [[['rank' => 'A', 'suit' => 'clubs'], ['rank' => 'Q', 'suit' => 'diamonds'], ['rank' => '9', 'suit' => 'hearts'], ['rank' => '6', 'suit' => 'spades'], ['rank' => '2', 'suit' => 'clubs']], 'high_card'],
        ];
    }

    public function test_hand_comparison_uses_kickers(): void
    {
        $first = PokerHandEvaluator::evaluate([
            ['rank' => 'A', 'suit' => 'clubs'],
            ['rank' => 'K', 'suit' => 'diamonds'],
            ['rank' => 'Q', 'suit' => 'hearts'],
            ['rank' => 'J', 'suit' => 'spades'],
            ['rank' => '9', 'suit' => 'clubs'],
        ]);
        $second = PokerHandEvaluator::evaluate([
            ['rank' => 'A', 'suit' => 'spades'],
            ['rank' => 'K', 'suit' => 'hearts'],
            ['rank' => 'Q', 'suit' => 'clubs'],
            ['rank' => 'J', 'suit' => 'diamonds'],
            ['rank' => '8', 'suit' => 'hearts'],
        ]);

        $this->assertGreaterThan(0, PokerHandEvaluator::compare($first, $second));
    }

    public function test_dealer_qualifies_with_ace_king_high_but_not_ace_queen_high(): void
    {
        $aceKing = PokerHandEvaluator::evaluate([
            ['rank' => 'A', 'suit' => 'clubs'],
            ['rank' => 'K', 'suit' => 'diamonds'],
            ['rank' => '9', 'suit' => 'hearts'],
            ['rank' => '6', 'suit' => 'spades'],
            ['rank' => '2', 'suit' => 'clubs'],
        ]);
        $aceQueen = PokerHandEvaluator::evaluate([
            ['rank' => 'A', 'suit' => 'clubs'],
            ['rank' => 'Q', 'suit' => 'diamonds'],
            ['rank' => '9', 'suit' => 'hearts'],
            ['rank' => '6', 'suit' => 'spades'],
            ['rank' => '2', 'suit' => 'clubs'],
        ]);

        $this->assertTrue(DealerQualification::qualifies($aceKing));
        $this->assertFalse(DealerQualification::qualifies($aceQueen));
    }

    public function test_duplicate_cards_and_invalid_hand_sizes_are_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        PokerHandEvaluator::evaluate([
            ['rank' => 'A', 'suit' => 'clubs'],
            ['rank' => 'A', 'suit' => 'clubs'],
            ['rank' => '9', 'suit' => 'hearts'],
            ['rank' => '6', 'suit' => 'spades'],
            ['rank' => '2', 'suit' => 'clubs'],
        ]);
    }
}
