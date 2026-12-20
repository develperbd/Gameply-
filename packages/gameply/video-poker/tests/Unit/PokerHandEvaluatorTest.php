<?php

declare(strict_types=1);

namespace Gameply\VideoPoker\Tests\Unit;

use Gameply\VideoPoker\Domain\PokerHandEvaluator;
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
            'jacks or better' => [[['rank' => 'A', 'suit' => 'clubs'], ['rank' => 'A', 'suit' => 'diamonds'], ['rank' => '5', 'suit' => 'hearts'], ['rank' => '8', 'suit' => 'spades'], ['rank' => '2', 'suit' => 'clubs']], 'jacks_or_better'],
            'low pair' => [[['rank' => '9', 'suit' => 'clubs'], ['rank' => '9', 'suit' => 'diamonds'], ['rank' => '5', 'suit' => 'hearts'], ['rank' => '8', 'suit' => 'spades'], ['rank' => '2', 'suit' => 'clubs']], 'high_card'],
            'high card' => [[['rank' => 'A', 'suit' => 'clubs'], ['rank' => 'Q', 'suit' => 'diamonds'], ['rank' => '9', 'suit' => 'hearts'], ['rank' => '6', 'suit' => 'spades'], ['rank' => '2', 'suit' => 'clubs']], 'high_card'],
        ];
    }

    public function test_invalid_card_count_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        PokerHandEvaluator::evaluate([]);
    }
}
