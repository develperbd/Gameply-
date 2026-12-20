<?php

declare(strict_types=1);

namespace Gameply\SicBo\Tests\Unit;

use Gameply\SicBo\Domain\DiceRoll;
use Gameply\SicBo\Domain\SicBoPrediction;
use Gameply\SicBo\Domain\SicBoProbability;
use Gameply\SicBo\Domain\SicBoScorer;
use PHPUnit\Framework\TestCase;

final class SicBoPredictionTest extends TestCase
{
    public function test_dice_generation_returns_three_values_in_range(): void
    {
        $dice = DiceRoll::generate();

        $this->assertCount(3, $dice);
        foreach ($dice as $die) {
            $this->assertGreaterThanOrEqual(1, $die);
            $this->assertLessThanOrEqual(6, $die);
        }
        $this->assertGreaterThanOrEqual(3, DiceRoll::sum($dice));
        $this->assertLessThanOrEqual(18, DiceRoll::sum($dice));
    }

    public function test_big_and_small_boundaries_exclude_triples(): void
    {
        $this->assertTrue(SicBoPrediction::matches([3, 4, 4], 'big', null));
        $this->assertTrue(SicBoPrediction::matches([2, 3, 4], 'small', null));
        $this->assertFalse(SicBoPrediction::matches([4, 4, 4], 'small', null));
        $this->assertFalse(SicBoPrediction::matches([6, 6, 6], 'big', null));
    }

    public function test_exact_total_any_triple_specific_triple_and_pair(): void
    {
        $this->assertTrue(SicBoPrediction::matches([1, 2, 3], 'exact_total', 6));
        $this->assertTrue(SicBoPrediction::matches([5, 5, 5], 'any_triple', null));
        $this->assertTrue(SicBoPrediction::matches([4, 4, 4], 'specific_triple', 4));
        $this->assertTrue(SicBoPrediction::matches([2, 2, 5], 'specific_pair', 2));
        $this->assertFalse(SicBoPrediction::matches([2, 2, 2], 'specific_pair', 2));
    }

    public function test_probability_counts_match_three_dice_combinatorics(): void
    {
        $this->assertSame(216, SicBoProbability::totalOutcomes());
        $this->assertSame(105, SicBoProbability::countFor('big'));
        $this->assertSame(105, SicBoProbability::countFor('small'));
        $this->assertSame(6, SicBoProbability::countFor('any_triple'));
        $this->assertSame(1, SicBoProbability::countFor('specific_triple', 6));
        $this->assertSame(15, SicBoProbability::countFor('specific_pair', 6));
        $this->assertSame(27, SicBoProbability::countFor('exact_total', 10));
        $this->assertSame(0, SicBoProbability::countFor('exact_total', 3));
        $this->assertSame(0, SicBoProbability::countFor('exact_total', 18));
        $this->assertSame(216, array_sum(SicBoProbability::sumDistribution()));
    }

    public function test_commitment_is_deterministic_and_score_is_zero_when_prediction_misses(): void
    {
        $dice = [2, 3, 5];
        $commitment = DiceRoll::commitment('round-uuid', 'secret-nonce', $dice);

        $this->assertSame($commitment, DiceRoll::commitment('round-uuid', 'secret-nonce', $dice));
        $this->assertSame(64, strlen($commitment));
        $this->assertSame(0, SicBoScorer::score('big', false));
    }
}
