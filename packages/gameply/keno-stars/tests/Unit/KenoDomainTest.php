<?php

declare(strict_types=1);

namespace Gameply\KenoStars\Tests\Unit;

use Gameply\KenoStars\Domain\KenoProbability;
use Gameply\KenoStars\Domain\KenoResult;
use Gameply\KenoStars\Domain\KenoScorer;
use Gameply\KenoStars\Domain\KenoSelection;
use Gameply\KenoStars\Domain\NumberPool;
use InvalidArgumentException;
use Tests\TestCase;

final class KenoDomainTest extends TestCase
{
    public function test_number_pool_has_eighty_unique_values_and_secure_shuffle(): void
    {
        $pool = NumberPool::values();
        $shuffled = NumberPool::shuffled();

        $this->assertSame(range(1, 80), $pool);
        $this->assertCount(80, $shuffled);
        $this->assertCount(80, array_unique($shuffled));
        $this->assertEqualsCanonicalizing($pool, $shuffled);
    }

    public function test_selection_is_sorted_and_requires_five_unique_integers(): void
    {
        $this->assertSame([2, 5, 12, 40, 80], KenoSelection::canonicalize([40, 2, 80, 12, 5]));

        foreach ([[1, 2, 3, 4], [1, 2, 3, 4, 5, 6], [1, 2, 2, 4, 5], [0, 2, 3, 4, 5], [1, 2, 3, 4, 81], ['1', 2, 3, 4, 5]] as $invalid) {
            try {
                KenoSelection::canonicalize($invalid);
                $this->fail('Invalid selection was accepted.');
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_match_intersection_is_sorted_and_unique(): void
    {
        $this->assertSame([2, 5, 80], KenoResult::matches([2, 5, 12, 40, 80], [1, 2, 5, 8, 20, 80]));
    }

    public function test_hypergeometric_distribution_is_exact_and_sums_to_total(): void
    {
        $distribution = KenoProbability::distribution();

        $this->assertSame(3535316142212174320, KenoProbability::totalOutcomes());
        $this->assertSame([
            803167998494073240,
            1434228568739416500,
            956152379159611000,
            296736945256431000,
            42750237875926500,
            2280012686716080,
        ], array_values($distribution));
        $this->assertSame(KenoProbability::totalOutcomes(), array_sum($distribution));
        $this->assertEqualsWithDelta(100.0, array_sum(array_map(KenoProbability::percentage(...), $distribution)), 0.000001);
    }

    public function test_combination_function_handles_boundaries_and_invalid_inputs(): void
    {
        $this->assertSame(1, KenoProbability::choose(80, 0));
        $this->assertSame(10, KenoProbability::choose(5, 3));
        $this->assertSame(0, KenoProbability::choose(5, 6));
    }

    public function test_fixed_score_table_is_applied_by_match_count(): void
    {
        $this->assertSame([0, 0, 5, 15, 30, 50], array_map(KenoScorer::score(...), range(0, 5)));
    }
}
