<?php

declare(strict_types=1);

namespace Gameply\TeenPatti\Tests\Unit;

use Gameply\TeenPatti\Domain\TeenPattiComparison;
use Gameply\TeenPatti\Domain\TeenPattiDecisionScorer;
use Gameply\TeenPatti\Domain\TeenPattiDeck;
use Gameply\TeenPatti\Domain\TeenPattiHandEvaluator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class TeenPattiHandEvaluatorTest extends TestCase
{
    public function test_deck_contains_52_unique_cards_and_secure_shuffle_preserves_all_cards(): void
    {
        $deck = TeenPattiDeck::shuffled();
        $this->assertCount(52, $deck);
        $this->assertCount(52, array_unique(array_map(
            static fn (array $card): string => $card['rank'].':'.$card['suit'],
            $deck,
        )));
        $this->assertSame(52, count(array_unique(array_map(
            static fn (array $card): string => $card['rank'].':'.$card['suit'],
            TeenPattiDeck::shuffled(),
        ))));
    }

    public function test_all_six_hand_categories_are_ranked_correctly(): void
    {
        $this->assertSame('trail', TeenPattiHandEvaluator::evaluate($this->hand(['A', 'A', 'A']))['category']);
        $this->assertSame('pure_sequence', TeenPattiHandEvaluator::evaluate($this->hand(['A', 'K', 'Q'], 'spades'))['category']);
        $this->assertSame('sequence', TeenPattiHandEvaluator::evaluate([
            ['rank' => 'K', 'suit' => 'spades'],
            ['rank' => 'Q', 'suit' => 'hearts'],
            ['rank' => 'J', 'suit' => 'clubs'],
        ])['category']);
        $this->assertSame('color', TeenPattiHandEvaluator::evaluate($this->hand(['A', '9', '4'], 'hearts'))['category']);
        $this->assertSame('pair', TeenPattiHandEvaluator::evaluate($this->hand(['Q', 'Q', '4']))['category']);
        $this->assertSame('high_card', TeenPattiHandEvaluator::evaluate($this->hand(['A', '9', '4']))['category']);
    }

    public function test_sequence_order_is_ace_king_queen_then_ace_two_three_then_king_queen_jack(): void
    {
        $akq = TeenPattiHandEvaluator::evaluate($this->hand(['A', 'K', 'Q']));
        $a23 = TeenPattiHandEvaluator::evaluate($this->hand(['A', '3', '2']));
        $kqj = TeenPattiHandEvaluator::evaluate($this->hand(['K', 'Q', 'J']));

        $this->assertSame('player', TeenPattiComparison::winner($akq, $a23));
        $this->assertSame('player', TeenPattiComparison::winner($a23, $kqj));
    }

    public function test_no_invalid_ace_wraparound_sequence_is_accepted(): void
    {
        $invalidWrap = TeenPattiHandEvaluator::evaluate($this->hand(['A', 'K', '2']));
        $this->assertSame('high_card', $invalidWrap['category']);
    }

    public function test_pair_rank_beats_kicker_and_trail_beats_pure_sequence(): void
    {
        $strongPair = TeenPattiHandEvaluator::evaluate($this->hand(['K', 'K', '2']));
        $weakPair = TeenPattiHandEvaluator::evaluate($this->hand(['Q', 'Q', 'A']));
        $this->assertSame('player', TeenPattiComparison::winner($strongPair, $weakPair));

        $trail = TeenPattiHandEvaluator::evaluate($this->hand(['2', '2', '2']));
        $pureSequence = TeenPattiHandEvaluator::evaluate($this->hand(['A', 'K', 'Q'], 'spades'));
        $this->assertSame('player', TeenPattiComparison::winner($trail, $pureSequence));
    }

    public function test_pair_kicker_and_high_card_tie_breakers_are_lexicographic(): void
    {
        $pairWithAce = TeenPattiHandEvaluator::evaluate($this->hand(['Q', 'Q', 'A']));
        $pairWithKing = TeenPattiHandEvaluator::evaluate($this->hand(['Q', 'Q', 'K']));
        $this->assertSame('player', TeenPattiComparison::winner($pairWithAce, $pairWithKing));

        $aceNineFour = TeenPattiHandEvaluator::evaluate($this->hand(['A', '9', '4']));
        $aceEightFive = TeenPattiHandEvaluator::evaluate($this->hand(['A', '8', '5']));
        $this->assertSame('player', TeenPattiComparison::winner($aceNineFour, $aceEightFive));
    }

    public function test_suits_never_break_an_equal_rank_tie(): void
    {
        $clubs = TeenPattiHandEvaluator::evaluate([
            ['rank' => 'A', 'suit' => 'clubs'],
            ['rank' => '9', 'suit' => 'diamonds'],
            ['rank' => '4', 'suit' => 'hearts'],
        ]);
        $spades = TeenPattiHandEvaluator::evaluate([
            ['rank' => 'A', 'suit' => 'spades'],
            ['rank' => '9', 'suit' => 'clubs'],
            ['rank' => '4', 'suit' => 'diamonds'],
        ]);
        $this->assertSame('tie', TeenPattiComparison::winner($clubs, $spades));
    }

    public function test_invalid_duplicate_or_wrong_card_count_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        TeenPattiHandEvaluator::evaluate([
            ['rank' => 'A', 'suit' => 'spades'],
            ['rank' => 'A', 'suit' => 'spades'],
            ['rank' => 'K', 'suit' => 'hearts'],
        ]);
    }

    public function test_malformed_card_shape_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        TeenPattiHandEvaluator::evaluate([
            ['rank' => 'A', 'suit' => 'spades'],
            'not-a-card',
            ['rank' => 'K', 'suit' => 'hearts'],
        ]);
    }

    public function test_showdown_and_fold_score_matrix(): void
    {
        $this->assertSame(40, TeenPattiDecisionScorer::score('showdown', 'player'));
        $this->assertSame(10, TeenPattiDecisionScorer::score('showdown', 'tie'));
        $this->assertSame(0, TeenPattiDecisionScorer::score('showdown', 'dealer'));
        $this->assertSame(15, TeenPattiDecisionScorer::score('fold', 'dealer'));
        $this->assertSame(0, TeenPattiDecisionScorer::score('fold', 'player'));
        $this->assertSame(0, TeenPattiDecisionScorer::score('fold', 'tie'));
    }

    public function test_commitment_is_deterministic_and_sensitive_to_revealed_cards(): void
    {
        $player = $this->hand(['A', 'K', 'Q']);
        $dealer = $this->hand(['9', '8', '7'], 'hearts');
        $commitment = TeenPattiDeck::commitment('round-uuid', 'secret-nonce', $player, $dealer);

        $this->assertSame($commitment, TeenPattiDeck::commitment('round-uuid', 'secret-nonce', $player, $dealer));
        $this->assertNotSame($commitment, TeenPattiDeck::commitment('round-uuid', 'secret-nonce', $player, $this->hand(['9', '8', '6'], 'hearts')));
        $this->assertSame(64, strlen($commitment));
    }

    private function hand(array $ranks, string $suit = 'clubs'): array
    {
        $suits = ['clubs', 'diamonds', 'hearts'];

        return array_map(
            static fn (string $rank, int $index): array => ['rank' => $rank, 'suit' => $suit === 'clubs' ? $suits[$index] : $suit],
            $ranks,
            array_keys($ranks),
        );
    }
}
