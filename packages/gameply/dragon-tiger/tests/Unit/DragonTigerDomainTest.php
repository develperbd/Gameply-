<?php

declare(strict_types=1);

namespace Gameply\DragonTiger\Tests\Unit;

use Gameply\DragonTiger\Domain\CardDeck;
use Gameply\DragonTiger\Domain\DragonTigerPrediction;
use Gameply\DragonTiger\Domain\DragonTigerResult;
use Gameply\DragonTiger\Domain\PracticeScorer;
use PHPUnit\Framework\TestCase;

final class DragonTigerDomainTest extends TestCase
{
    public function test_deck_contains_52_unique_cards(): void
    {
        $deck = CardDeck::shuffled();
        $identifiers = array_map(static fn (array $card): string => $card['rank'].'-'.$card['suit'], $deck);

        $this->assertCount(52, $deck);
        $this->assertCount(52, array_unique($identifiers));
    }

    public function test_ace_is_high_and_face_card_values_are_standard(): void
    {
        $this->assertSame(14, CardDeck::rankValue('A'));
        $this->assertSame(13, CardDeck::rankValue('K'));
        $this->assertSame(12, CardDeck::rankValue('Q'));
        $this->assertSame(11, CardDeck::rankValue('J'));
        $this->assertSame(10, CardDeck::rankValue('10'));
    }

    public function test_dragon_tiger_and_tie_comparisons_use_rank_only(): void
    {
        $dragon = ['rank' => 'A', 'suit' => 'clubs'];
        $tiger = ['rank' => 'K', 'suit' => 'spades'];
        $sameRankDifferentSuits = ['rank' => 'A', 'suit' => 'hearts'];

        $this->assertSame('dragon', DragonTigerResult::winner($dragon, $tiger));
        $this->assertSame('tiger', DragonTigerResult::winner($tiger, $dragon));
        $this->assertSame('tie', DragonTigerResult::winner($dragon, $sameRankDifferentSuits));
    }

    public function test_card_commitment_is_deterministic_for_same_result(): void
    {
        $dragon = ['rank' => 'A', 'suit' => 'clubs'];
        $tiger = ['rank' => 'K', 'suit' => 'spades'];
        $commitment = CardDeck::commitment('round-uuid', 'nonce-hex', $dragon, $tiger);

        $this->assertSame($commitment, CardDeck::commitment('round-uuid', 'nonce-hex', $dragon, $tiger));
        $this->assertSame(64, strlen($commitment));
    }

    public function test_prediction_validation_and_fixed_practice_scores(): void
    {
        $this->assertTrue(DragonTigerPrediction::matches('dragon', 'dragon'));
        $this->assertFalse(DragonTigerPrediction::matches('tiger', 'dragon'));
        $this->assertSame(10, PracticeScorer::score('dragon', true));
        $this->assertSame(10, PracticeScorer::score('tiger', true));
        $this->assertSame(25, PracticeScorer::score('tie', true));
        $this->assertSame(0, PracticeScorer::score('tie', false));
    }

    public function test_invalid_prediction_is_rejected(): void
    {
        $this->expectException(\\InvalidArgumentException::class);
        DragonTigerPrediction::validate('draw');
    }
}
