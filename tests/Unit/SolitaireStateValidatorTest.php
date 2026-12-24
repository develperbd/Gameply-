<?php

declare(strict_types=1);

namespace Tests\Unit;

use Gameply\SolitaireClassic\Domain\SolitaireDeck;
use Gameply\SolitaireClassic\Domain\SolitaireRules;
use Gameply\SolitaireClassic\Domain\SolitaireStateValidator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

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

    public function test_invalid_state_metadata_is_rejected(): void
    {
        $state = SolitaireRules::newState(SolitaireDeck::shuffled(), 'draw-one');
        $state['draw_mode'] = 'draw-four';

        $this->expectException(InvalidArgumentException::class);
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

        self::assertSame([], $state['stock']);
        self::assertCount(24, $state['waste']);
        $state = SolitaireRules::draw($state);
        self::assertSame([], $state['waste']);
        self::assertCount(24, $state['stock']);
        SolitaireStateValidator::assertState($state);
    }

    public function test_draw_one_exposes_exactly_one_card(): void
    {
        $state = SolitaireRules::newState(SolitaireDeck::shuffled(), 'draw-one');
        $state = SolitaireRules::draw($state);

        self::assertCount(23, $state['stock']);
        self::assertCount(1, $state['waste']);
        self::assertTrue($state['waste'][0]['face_up']);
        SolitaireStateValidator::assertState($state);
    }

    public function test_king_can_move_from_waste_to_an_empty_tableau_column(): void
    {
        $state = SolitaireRules::newState(SolitaireDeck::ordered(), 'draw-one');
        $king = array_pop($state['tableau'][0]);
        $state['waste'][] = $king;
        SolitaireStateValidator::assertState($state);

        $state = SolitaireRules::move($state, 'waste:0', 'tableau:0', 'spades-K');

        self::assertSame('spades-K', $state['tableau'][0][0]['id']);
        self::assertSame([], $state['waste']);
        SolitaireStateValidator::assertState($state);
    }

    public function test_non_king_cannot_start_an_empty_tableau_column(): void
    {
        $state = SolitaireRules::newState(SolitaireDeck::ordered(), 'draw-one');
        $card = array_pop($state['stock']);
        $card['face_up'] = true;
        $state['waste'][] = $card;
        $king = array_pop($state['tableau'][0]);
        $king['face_up'] = false;
        $state['stock'][] = $king;
        SolitaireStateValidator::assertState($state);

        $this->expectException(InvalidArgumentException::class);
        SolitaireRules::move($state, 'waste:0', 'tableau:0', $card['id']);
    }

    public function test_waste_move_must_reference_the_actual_exposed_card(): void
    {
        $state = SolitaireRules::newState(SolitaireDeck::shuffled(), 'draw-one');
        $state = SolitaireRules::draw($state);

        $this->expectException(InvalidArgumentException::class);
        SolitaireRules::move($state, 'waste:0', 'tableau:0', 'forged-card-id');
    }

    public function test_draw_three_only_allows_the_exposed_waste_card(): void
    {
        $state = SolitaireRules::newState(SolitaireDeck::shuffled(), 'draw-three');
        $state = SolitaireRules::draw($state);
        $hiddenWasteCard = $state['waste'][0];

        $this->expectException(InvalidArgumentException::class);
        SolitaireRules::move($state, 'waste:0', 'tableau:0', $hiddenWasteCard['id']);
    }

    public function test_recycling_stock_restores_the_oldest_waste_card_as_the_next_draw(): void
    {
        $state = SolitaireRules::newState(SolitaireDeck::ordered(), 'draw-one');
        for ($index = 0; $index < 24; $index++) {
            $state = SolitaireRules::draw($state);
        }

        $firstWasteCardId = $state['waste'][0]['id'];
        $state = SolitaireRules::draw($state);
        self::assertCount(24, $state['stock']);
        self::assertSame([], $state['waste']);

        $state = SolitaireRules::draw($state);
        self::assertSame($firstWasteCardId, $state['waste'][0]['id']);
        SolitaireStateValidator::assertState($state);
    }

    public function test_valid_multi_card_tableau_run_moves_and_flips_exposed_card(): void
    {
        $state = $this->stateWithTableau([
            0 => [
                ['diamonds-K', false],
                ['hearts-Q', true],
                ['clubs-J', true],
            ],
            1 => [
                ['spades-K', true],
            ],
        ]);

        $state = SolitaireRules::move($state, 'tableau:0', 'tableau:1', 'hearts-Q');

        self::assertCount(1, $state['tableau'][0]);
        self::assertSame('diamonds-K', $state['tableau'][0][0]['id']);
        self::assertTrue($state['tableau'][0][0]['face_up']);
        self::assertSame(
            ['spades-K', 'hearts-Q', 'clubs-J'],
            array_column($state['tableau'][1], 'id'),
        );
        SolitaireStateValidator::assertState($state);
    }

    public function test_invalid_face_up_tableau_run_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->stateWithTableau([
            0 => [
                ['diamonds-K', false],
                ['hearts-Q', true],
                ['diamonds-J', true],
            ],
        ]);
    }

    public function test_foundation_accepts_ace_then_next_rank_only_in_matching_suit(): void
    {
        $state = SolitaireRules::newState(SolitaireDeck::ordered(), 'draw-one');
        $state = $this->moveStockCardToWaste($state, 'clubs-A');
        $state = SolitaireRules::move($state, 'waste:0', 'foundation:clubs', 'clubs-A');
        $state = $this->moveStockCardToWaste($state, 'clubs-2');
        $state = SolitaireRules::move($state, 'waste:0', 'foundation:clubs', 'clubs-2');

        self::assertSame(['clubs-A', 'clubs-2'], array_column($state['foundations']['clubs'], 'id'));
        SolitaireStateValidator::assertState($state);
    }

    public function test_top_foundation_card_can_move_back_to_a_valid_tableau_pile(): void
    {
        $state = $this->stateWithTableau([
            0 => [
                ['diamonds-2', true],
            ],
        ]);
        $state = $this->moveStockCardToWaste($state, 'clubs-A');
        $state = SolitaireRules::move($state, 'waste:0', 'foundation:clubs', 'clubs-A');

        $legalMoves = SolitaireRules::legalMoves($state, true);
        self::assertContains('foundation:clubs', array_column($legalMoves, 'source'));

        $state = SolitaireRules::move($state, 'foundation:clubs', 'tableau:0', 'clubs-A', true);

        self::assertSame('clubs-A', $state['tableau'][0][1]['id']);
        self::assertSame([], $state['foundations']['clubs']);
        SolitaireStateValidator::assertState($state);
    }

    public function test_foundation_return_is_disabled_by_default(): void
    {
        $state = $this->stateWithTableau([
            0 => [
                ['diamonds-2', true],
            ],
        ]);
        $state = $this->moveStockCardToWaste($state, 'clubs-A');
        $state = SolitaireRules::move($state, 'waste:0', 'foundation:clubs', 'clubs-A');

        $this->expectException(InvalidArgumentException::class);
        SolitaireRules::move($state, 'foundation:clubs', 'tableau:0', 'clubs-A');
    }

    public function test_only_the_top_foundation_card_can_be_moved(): void
    {
        $state = SolitaireRules::newState(SolitaireDeck::ordered(), 'draw-one');
        $state = $this->moveStockCardToWaste($state, 'clubs-A');
        $state = SolitaireRules::move($state, 'waste:0', 'foundation:clubs', 'clubs-A');
        $state = $this->moveStockCardToWaste($state, 'clubs-2');
        $state = SolitaireRules::move($state, 'waste:0', 'foundation:clubs', 'clubs-2');

        $this->expectException(InvalidArgumentException::class);
        SolitaireRules::move($state, 'foundation:clubs', 'tableau:0', 'clubs-A');
    }

    public function test_foundation_rejects_a_card_of_another_suit(): void
    {
        $state = SolitaireRules::newState(SolitaireDeck::ordered(), 'draw-one');
        $state = $this->moveStockCardToWaste($state, 'clubs-A');

        $this->expectException(InvalidArgumentException::class);
        SolitaireRules::move($state, 'waste:0', 'foundation:hearts', 'clubs-A');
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

        $state['status'] = 'won';

        self::assertNull(SolitaireRules::hint($state));
    }

    private function stateWithTableau(array $columns): array
    {
        $deck = SolitaireDeck::ordered();
        $byId = [];
        foreach ($deck as $card) {
            $byId[$card['id']] = $card;
        }

        $used = [];
        $tableau = array_fill(0, 7, []);
        foreach ($columns as $column => $cards) {
            foreach ($cards as [$id, $faceUp]) {
                $card = $byId[$id];
                $card['face_up'] = $faceUp;
                $tableau[$column][] = $card;
                $used[$id] = true;
            }
        }

        $stock = [];
        foreach ($deck as $card) {
            if (isset($used[$card['id']])) {
                continue;
            }
            $card['face_up'] = false;
            $stock[] = $card;
        }

        $state = [
            'draw_mode' => 'draw-one',
            'stock' => $stock,
            'waste' => [],
            'tableau' => $tableau,
            'foundations' => ['clubs' => [], 'diamonds' => [], 'hearts' => [], 'spades' => []],
            'moves' => 0,
            'status' => 'active',
        ];
        SolitaireStateValidator::assertState($state);

        return $state;
    }

    private function moveStockCardToWaste(array $state, string $cardId): array
    {
        $index = array_search($cardId, array_column($state['stock'], 'id'), true);
        self::assertNotFalse($index);
        $card = array_splice($state['stock'], $index, 1)[0];
        $card['face_up'] = true;
        $state['waste'][] = $card;
        SolitaireStateValidator::assertState($state);

        return $state;
    }
}
