<?php

declare(strict_types=1);

namespace Gameply\ClassicBlackjack\Tests\Unit;

use Gameply\ClassicBlackjack\Domain\HandValue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HandValueTest extends TestCase
{
    #[DataProvider('handValues')]
    public function test_hand_value_handles_aces_and_busts(array $cards, int $total, bool $soft, bool $bust): void
    {
        $value = HandValue::calculate($cards);

        $this->assertSame($total, $value['total']);
        $this->assertSame($soft, $value['soft']);
        $this->assertSame($bust, $value['bust']);
    }

    public static function handValues(): array
    {
        return [
            'soft seventeen' => [[['rank' => 'A'], ['rank' => '6']], 17, true, false],
            'ace reduced to one' => [[['rank' => 'A'], ['rank' => '6'], ['rank' => '10']], 17, false, false],
            'natural blackjack' => [[['rank' => 'A'], ['rank' => 'K']], 21, true, false],
            'multiple aces' => [[['rank' => 'A'], ['rank' => 'A'], ['rank' => '9']], 21, true, false],
            'bust' => [[['rank' => '10'], ['rank' => '9'], ['rank' => '5']], 24, false, true],
        ];
    }

    public function test_blackjack_requires_exactly_two_cards(): void
    {
        $value = HandValue::calculate([
            ['rank' => '5'],
            ['rank' => '6'],
            ['rank' => '10'],
        ]);

        $this->assertSame(21, $value['total']);
        $this->assertFalse($value['blackjack']);
    }
}
