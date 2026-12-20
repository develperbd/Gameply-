<?php

declare(strict_types=1);

namespace Gameply\BaccaratRoyale\Tests\Unit;

use Gameply\BaccaratRoyale\Domain\BaccaratHandValue;
use PHPUnit\Framework\TestCase;

final class BaccaratHandValueTest extends TestCase
{
    public function test_baccarat_card_values_are_correct(): void
    {
        $this->assertSame(1, BaccaratHandValue::cardValue(['rank' => 'A']));
        $this->assertSame(9, BaccaratHandValue::cardValue(['rank' => '9']));
        $this->assertSame(0, BaccaratHandValue::cardValue(['rank' => '10']));
        $this->assertSame(0, BaccaratHandValue::cardValue(['rank' => 'J']));
        $this->assertSame(0, BaccaratHandValue::cardValue(['rank' => 'Q']));
        $this->assertSame(0, BaccaratHandValue::cardValue(['rank' => 'K']));
    }

    public function test_hand_total_uses_modulo_ten(): void
    {
        $this->assertSame(6, BaccaratHandValue::total([
            ['rank' => '8'],
            ['rank' => '7'],
            ['rank' => 'A'],
        ]));
    }
}
