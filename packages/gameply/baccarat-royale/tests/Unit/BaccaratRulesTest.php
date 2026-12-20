<?php

declare(strict_types=1);

namespace Gameply\BaccaratRoyale\Tests\Unit;

use Gameply\BaccaratRoyale\Domain\BaccaratRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BaccaratRulesTest extends TestCase
{
    public function test_player_draws_on_zero_through_five_and_stands_on_six_and_seven(): void
    {
        foreach (range(0, 5) as $total) {
            $this->assertTrue(BaccaratRules::playerShouldDraw($total));
        }

        $this->assertFalse(BaccaratRules::playerShouldDraw(6));
        $this->assertFalse(BaccaratRules::playerShouldDraw(7));
    }

    #[DataProvider('bankerDrawCases')]
    public function test_banker_third_card_table(int $bankerTotal, ?int $playerThirdValue, bool $shouldDraw): void
    {
        $this->assertSame($shouldDraw, BaccaratRules::bankerShouldDraw($bankerTotal, $playerThirdValue));
    }

    public static function bankerDrawCases(): array
    {
        return [
            'banker 0 always draws' => [0, 8, true],
            'banker 2 always draws' => [2, 9, true],
            'banker 3 draws unless player third is 8' => [3, 8, false],
            'banker 3 draws on player third 7' => [3, 7, true],
            'banker 4 draws on 2' => [4, 2, true],
            'banker 4 stands on 1' => [4, 1, false],
            'banker 5 draws on 4' => [5, 4, true],
            'banker 5 stands on 3' => [5, 3, false],
            'banker 6 draws on 6' => [6, 6, true],
            'banker 6 stands on 5' => [6, 5, false],
            'banker 7 stands' => [7, 7, false],
            'player stands and banker 5 draws' => [5, null, true],
            'player stands and banker 6 stands' => [6, null, false],
        ];
    }

    public function test_natural_stops_drawing(): void
    {
        $this->assertTrue(BaccaratRules::hasNatural(
            [['rank' => '9'], ['rank' => 'K']],
            [['rank' => '2'], ['rank' => '3']],
        ));

        $this->assertFalse(BaccaratRules::hasNatural(
            [['rank' => '4'], ['rank' => '3']],
            [['rank' => '2'], ['rank' => '3']],
        ));
    }

    public function test_outcome_selects_highest_modulo_ten_total(): void
    {
        $this->assertSame('player', BaccaratRules::outcome(8, 4));
        $this->assertSame('banker', BaccaratRules::outcome(3, 7));
        $this->assertSame('tie', BaccaratRules::outcome(6, 6));
    }
}
