<?php

declare(strict_types=1);

namespace Gameply\RoyalRoulette\Tests\Unit;

use Gameply\RoyalRoulette\Domain\RouletteWheel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RouletteWheelTest extends TestCase
{
    public function test_european_wheel_contains_each_number_exactly_once(): void
    {
        self::assertCount(37, RouletteWheel::ORDER);
        self::assertSame(range(0, 36), (function (): array {
            $numbers = RouletteWheel::ORDER;
            sort($numbers);

            return $numbers;
        })());
    }

    public function test_zero_is_green_and_never_matches_even_money_predictions(): void
    {
        self::assertSame('green', RouletteWheel::color(0));
        self::assertFalse(RouletteWheel::matches(['type' => 'color', 'value' => 'red'], 0));
        self::assertFalse(RouletteWheel::matches(['type' => 'parity', 'value' => 'even'], 0));
        self::assertFalse(RouletteWheel::matches(['type' => 'range', 'value' => 'low'], 0));
        self::assertFalse(RouletteWheel::matches(['type' => 'dozen', 'value' => 1], 0));
        self::assertFalse(RouletteWheel::matches(['type' => 'column', 'value' => 1], 0));
    }

    #[DataProvider('validNumberCases')]
    public function test_number_color_parity_and_groups_are_derived_consistently(int $number, string $color, string $parity, string $range, int $dozen, int $column): void
    {
        self::assertSame($color, RouletteWheel::color($number));
        self::assertTrue(RouletteWheel::matches(['type' => 'color', 'value' => $color], $number));
        self::assertTrue(RouletteWheel::matches(['type' => 'parity', 'value' => $parity], $number));
        self::assertTrue(RouletteWheel::matches(['type' => 'range', 'value' => $range], $number));
        self::assertTrue(RouletteWheel::matches(['type' => 'dozen', 'value' => $dozen], $number));
        self::assertTrue(RouletteWheel::matches(['type' => 'column', 'value' => $column], $number));
    }

    public function test_out_of_range_numbers_are_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        RouletteWheel::color(37);
    }

    public static function validNumberCases(): array
    {
        return [
            '1' => [1, 'red', 'odd', 'low', 1, 1],
            '2' => [2, 'black', 'even', 'low', 1, 2],
            '12' => [12, 'red', 'even', 'low', 1, 3],
            '13' => [13, 'black', 'odd', 'low', 2, 1],
            '24' => [24, 'black', 'even', 'high', 2, 3],
            '25' => [25, 'red', 'odd', 'high', 3, 1],
            '36' => [36, 'red', 'even', 'high', 3, 3],
        ];
    }
}
