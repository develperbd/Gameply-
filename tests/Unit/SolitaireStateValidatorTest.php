<?php

declare(strict_types=1);

namespace Tests\\Unit;

use Gameply\\SolitaireClassic\\Domain\\SolitaireDeck;
use Gameply\\SolitaireClassic\\Domain\\SolitaireRules;
use Gameply\\SolitaireClassic\\Domain\\SolitaireStateValidator;
use InvalidArgumentException;
use PHPUnit\\Framework\\TestCase;

require_once __DIR__.'/../../packages/gameply/solitaire-classic/src/Domain/SolitaireDeck.php';
require_once __DIR__.'/../../packages/gameply/solitaire-classic/src/Domain/SolitaireStateValidator.php';
require_once __DIR__.'/../../packages/gameply/solitaire-classic/src/Domain/SolitaireRules.php';

final class SolitaireStateValidatorTest extends TestCase
{
    public function test_standard_deck_and_initial_deal_conserve_all_cards(): void
    {
        $deck = SolitaireDeck::shuffled();
        SolitaireStateValidator::assertDeck($deck);
        $state = SolitaireRules::newState($deck, 'draw-one');

        self::assertCount(24, $state['stock']);
        self::assertCount(7, $state['tableau']);
        self::assertSame([1, 2, 3, 4, 5, 6, 7], array_map('count', $state['tableau']));
        self::assertCount(52, array_merge($state['stock'], ...$state['tableau']));
        SolitaireStateValidator::assertState($state);
    }

    public function test_non_standard_or_duplicate_deck_is_rejected(): void
    {
        $deck = SolitaireDeck::ordered();
        $deck[1] = $deck[0];

        $this->expectException(InvalidArgumentException::class);
        SolitaireStateValidator::assertDeck($deck);
    }

    public function test_stock_draw_and_recycle_preserve_card_conservation(): void
    {
        $state = SolitaireRules::newState(SolitaireDeck::shuffled(), 'draw-three');
        for ($i = 0; $i < 8; $i++) {
            $state = SolitaireRules::draw($state);
            SolitaireStateValidator::assertState($state);
        }

        self::assertCount(24, $state['stock']);
        self::assertCount(24, $state['waste']);
        $state = SolitaireRules::draw($state);
        self::assertSame([], $state['waste']);
        self::assertCount(24, $state['stock']);
        SolitaireStateValidator::assertState($state);
    }

    public function test_state_with_duplicate_card_is_rejected(): void
    {
        $state = SolitaireRules::newState(SolitaireDeck::shuffled(), 'draw-one');
        $state['waste'][] = $state['stock'][0];

        $this->expectException(InvalidArgumentException::class);
        SolitaireStateValidator::assertState($state);
    }
    public function test_hint_returns_a_suggestion_without_mutating_state(): void
    {
        $state = SolitaireRules::newState(SolitaireDeck::ordered(), 'draw-one');
        $before = $state;

        self::assertIsArray(SolitaireRules::hint($state));
        self::assertSame($before, $state);
    }

    public function test_hint_returns_null_when_all_cards_are_in_foundations(): void
    {
        $state = SolitaireRules::newState(SolitaireDeck::ordered(), 'draw-one');
        $state['stock'] = [];
        $state['waste'] = [];
        $state['tableau'] = array_fill(0, 7, []);

        foreach (['clubs', 'diamonds', 'hearts', 'spades'] as $suit) {
            $state['foundations'][$suit] = array_map(
                static function (array $card): array {
                    $card['face_up'] = true;

                    return $card;
                },
                array_values(array_filter(
                    SolitaireDeck::ordered(),
                    static fn (array $card): bool => $card['suit'] === $suit,
                )),
            );
        }

        self::assertNull(SolitaireRules::hint($state));
    }

}
