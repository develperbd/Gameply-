<?php

declare(strict_types=1);

namespace Gameply\ClassicBlackjack\Tests\Unit;

use Gameply\ClassicBlackjack\Domain\BlackjackRules;
use PHPUnit\Framework\TestCase;

final class BlackjackRulesTest extends TestCase
{
    public function test_dealer_stands_on_soft_seventeen(): void
    {
        $this->assertFalse(BlackjackRules::dealerShouldHit([
            ['rank' => 'A'],
            ['rank' => '6'],
        ]));
    }

    public function test_dealer_hits_below_seventeen(): void
    {
        $this->assertTrue(BlackjackRules::dealerShouldHit([
            ['rank' => '10'],
            ['rank' => '6'],
        ]));
    }

    public function test_natural_blackjack_beats_a_non_natural_twenty_one(): void
    {
        $this->assertSame('natural', BlackjackRules::result(
            [['rank' => 'A'], ['rank' => 'K']],
            [['rank' => '7'], ['rank' => '7'], ['rank' => '7']],
        ));
    }

    public function test_two_natural_blackjacks_push(): void
    {
        $this->assertSame('push', BlackjackRules::result(
            [['rank' => 'A'], ['rank' => 'K']],
            [['rank' => 'A'], ['rank' => 'Q']],
        ));
    }

    public function test_player_bust_is_a_loss(): void
    {
        $this->assertSame('loss', BlackjackRules::result(
            [['rank' => '10'], ['rank' => '8'], ['rank' => '5']],
            [['rank' => '10'], ['rank' => '7']],
        ));
    }
}
