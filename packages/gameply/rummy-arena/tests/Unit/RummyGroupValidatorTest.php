<?php

declare(strict_types=1);

namespace Gameply\RummyArena\Tests\Unit;

use Gameply\RummyArena\Domain\RummyDeck;
use Gameply\RummyArena\Domain\RummyGroupValidator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class RummyGroupValidatorTest extends TestCase
{
    public function test_shuffled_shoe_contains_108_unique_physical_cards_and_four_jokers(): void
    {
        $deck = RummyDeck::shuffled();
        $identities = array_map(RummyDeck::identity(...), $deck);

        $this->assertCount(108, $deck);
        $this->assertCount(108, array_unique($identities));
        $this->assertCount(4, array_filter($deck, static fn (array $card): bool => $card['kind'] === 'joker'));
        $this->assertCount(104, array_filter($deck, static fn (array $card): bool => $card['kind'] === 'card'));

        $reshuffled = RummyDeck::shuffle(array_slice($deck, 0, 30));
        $this->assertCount(30, $reshuffled);
        $this->assertEqualsCanonicalizing(
            array_map(RummyDeck::identity(...), array_slice($deck, 0, 30)),
            array_map(RummyDeck::identity(...), $reshuffled),
        );
    }

    public function test_commitment_is_deterministic_and_changes_when_deck_order_changes(): void
    {
        $deck = RummyDeck::shuffled();
        $wild = $deck[0];
        $discard = $deck[1];
        $commitment = RummyDeck::commitment('rummy-round', 'nonce-value', $deck, $wild, $discard);

        $this->assertSame($commitment, RummyDeck::commitment('rummy-round', 'nonce-value', $deck, $wild, $discard));
        $this->assertNotSame($commitment, RummyDeck::commitment('rummy-round', 'nonce-value', array_reverse($deck), $wild, $discard));
        $this->assertSame(64, strlen($commitment));
    }

    public function test_ace_low_and_ace_high_pure_sequences_are_valid(): void
    {
        $cards = [
            $this->card('a-clubs', 'A', 'clubs'),
            $this->card('2-clubs', '2', 'clubs'),
            $this->card('3-clubs', '3', 'clubs'),
            $this->card('q-hearts', 'Q', 'hearts'),
            $this->card('k-hearts', 'K', 'hearts'),
            $this->card('a-hearts', 'A', 'hearts'),
            $this->card('7c', '7', 'clubs'),
            $this->card('7d', '7', 'diamonds'),
            $this->card('7s', '7', 'spades'),
            $this->card('9c', '9', 'clubs'),
            $this->card('9d', '9', 'diamonds'),
            $this->card('9h', '9', 'hearts'),
            $this->card('9s', '9', 'spades'),
        ];

        $result = RummyGroupValidator::analyze($cards, 'J');

        $this->assertTrue($result['valid']);
        $this->assertSame(2, $result['pure_sequences']);
        $this->assertSame(2, $result['sequences']);
    }

    public function test_ace_low_four_card_sequence_is_valid(): void
    {
        $cards = [
            $this->card('a-clubs', 'A', 'clubs'),
            $this->card('2-clubs', '2', 'clubs'),
            $this->card('3-clubs', '3', 'clubs'),
            $this->card('4-clubs', '4', 'clubs'),
            $this->card('5-hearts', '5', 'hearts'),
            $this->card('6-hearts', '6', 'hearts'),
            $this->card('7-hearts', '7', 'hearts'),
            $this->card('8-clubs', '8', 'clubs'),
            $this->card('8-diamonds', '8', 'diamonds'),
            $this->card('8-hearts', '8', 'hearts'),
            $this->card('9-clubs', '9', 'clubs'),
            $this->card('9-diamonds', '9', 'diamonds'),
            $this->card('9-hearts', '9', 'hearts'),
        ];

        $result = RummyGroupValidator::analyze($cards, 'Q');

        $this->assertTrue($result['valid']);
        $this->assertSame(2, $result['sequences']);
        $this->assertSame(2, $result['pure_sequences']);
        $this->assertContains(
            4,
            array_column($result['groups'], 'card_count'),
        );
    }

    public function test_ace_king_two_wraparound_is_not_a_sequence(): void
    {
        $cards = [
            $this->card('a-clubs', 'A', 'clubs'),
            $this->card('k-clubs', 'K', 'clubs'),
            $this->card('2-clubs', '2', 'clubs'),
            $this->card('5c', '5', 'clubs'),
            $this->card('5d', '5', 'diamonds'),
            $this->card('5h', '5', 'hearts'),
            $this->card('8c', '8', 'clubs'),
            $this->card('8d', '8', 'diamonds'),
            $this->card('8h', '8', 'hearts'),
            $this->card('10c', '10', 'clubs'),
            $this->card('10d', '10', 'diamonds'),
            $this->card('10h', '10', 'hearts'),
            $this->card('js', 'J', 'spades'),
        ];

        $result = RummyGroupValidator::analyze($cards, 'Q');

        $this->assertFalse($result['valid']);
        $this->assertSame(0, $result['sequences']);
    }

    public function test_valid_declaration_requires_two_sequences_and_at_least_one_pure_sequence(): void
    {
        $cards = [
            $this->card('p-3', '3', 'clubs'),
            $this->card('p-4', '4', 'clubs'),
            $this->card('p-5', '5', 'clubs'),
            $this->card('p-6', '6', 'hearts'),
            $this->card('p-7', '7', 'hearts'),
            $this->joker('wild-1'),
            $this->card('p-9c', '9', 'clubs'),
            $this->card('p-9d', '9', 'diamonds'),
            $this->card('p-9h', '9', 'hearts'),
            $this->card('p-jc', 'J', 'clubs'),
            $this->card('p-jd', 'J', 'diamonds'),
            $this->card('p-jh', 'J', 'hearts'),
            $this->card('p-js', 'J', 'spades'),
        ];

        $result = RummyGroupValidator::analyze($cards, 'Q');

        $this->assertTrue($result['valid']);
        $this->assertGreaterThanOrEqual(2, $result['sequences']);
        $this->assertGreaterThanOrEqual(1, $result['pure_sequences']);
    }

    public function test_wild_rank_cards_cannot_count_as_pure_sequence_cards(): void
    {
        $cards = [
            $this->card('qh', 'Q', 'hearts'),
            $this->card('kh', 'K', 'hearts'),
            $this->card('ah', 'A', 'hearts'),
            $this->card('qs', 'Q', 'spades'),
            $this->card('2s', '2', 'spades'),
            $this->card('3s', '3', 'spades'),
            $this->card('5c', '5', 'clubs'),
            $this->card('5d', '5', 'diamonds'),
            $this->card('5h', '5', 'hearts'),
            $this->card('8c', '8', 'clubs'),
            $this->card('8d', '8', 'diamonds'),
            $this->card('8h', '8', 'hearts'),
            $this->card('10s', '10', 'spades'),
        ];

        $result = RummyGroupValidator::analyze($cards, 'Q');

        $this->assertFalse($result['valid']);
        $this->assertSame(0, $result['pure_sequences']);
    }

    public function test_sets_without_two_sequences_cannot_be_declared(): void
    {
        $cards = [];

        foreach (['2', '5', '8'] as $rank) {
            foreach (['clubs', 'diamonds', 'hearts', 'spades'] as $suit) {
                $cards[] = $this->card($rank.'-'.$suit, $rank, $suit);
            }
        }
        $cards[] = $this->card('10-spades', '10', 'spades');

        $result = RummyGroupValidator::analyze($cards, 'Q');

        $this->assertFalse($result['valid']);
        $this->assertSame(0, $result['pure_sequences']);
    }

    public function test_invalid_wild_rank_is_rejected(): void
    {
        $cards = array_map(
            fn (int $index): array => $this->card('card-'.$index, '2', ['clubs', 'diamonds', 'hearts'][$index % 3]),
            range(1, 13),
        );

        $this->expectException(InvalidArgumentException::class);
        RummyGroupValidator::analyze($cards, 'JOKER');
    }

    public function test_fourteen_card_bot_hand_gets_a_deterministic_potential_score(): void
    {
        $cards = [
            $this->card('a-3', '3', 'clubs'),
            $this->card('a-4', '4', 'clubs'),
            $this->card('a-5', '5', 'clubs'),
            $this->card('b-6', '6', 'hearts'),
            $this->card('b-7', '7', 'hearts'),
            $this->joker('bot-wild'),
            $this->card('c-9c', '9', 'clubs'),
            $this->card('c-9d', '9', 'diamonds'),
            $this->card('c-9h', '9', 'hearts'),
            $this->card('d-jc', 'J', 'clubs'),
            $this->card('d-jd', 'J', 'diamonds'),
            $this->card('d-jh', 'J', 'hearts'),
            $this->card('d-js', 'J', 'spades'),
            $this->card('loose-a', 'A', 'spades'),
        ];

        $first = RummyGroupValidator::potentialScore($cards, 'Q');
        $second = RummyGroupValidator::potentialScore($cards, 'Q');

        $this->assertSame($first, $second);
        $this->assertGreaterThan(0, $first);
    }

    public function test_wrong_hand_size_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        RummyGroupValidator::analyze([
            $this->card('same', 'A', 'spades'),
            $this->card('same', 'A', 'spades'),
            $this->card('other', 'K', 'hearts'),
        ], 'Q');
    }

    public function test_duplicate_physical_card_is_rejected(): void
    {
        $cards = [];
        for ($index = 1; $index <= 12; $index++) {
            $cards[] = $this->card('physical-'.$index, '2', 'clubs');
        }
        $cards[] = $cards[0];

        $this->expectException(InvalidArgumentException::class);
        RummyGroupValidator::analyze($cards, 'Q');
    }

    private function card(string $id, string $rank, string $suit): array
    {
        return ['id' => $id, 'kind' => 'card', 'copy' => 1, 'rank' => $rank, 'suit' => $suit];
    }

    private function joker(string $id): array
    {
        return ['id' => $id, 'kind' => 'joker', 'copy' => 1, 'rank' => null, 'suit' => null];
    }
}
