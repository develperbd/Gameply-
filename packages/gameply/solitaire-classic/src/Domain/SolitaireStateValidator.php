<?php

declare(strict_types=1);

namespace Gameply\SolitaireClassic\Domain;

use InvalidArgumentException;

final class SolitaireStateValidator
{
    private const SUITS = ['clubs', 'diamonds', 'hearts', 'spades'];

    public static function assertDeck(array $deck): void
    {
        if (count($deck) !== 52) {
            throw new InvalidArgumentException('A Solitaire deck must contain exactly 52 cards.');
        }

        $seen = [];
        foreach ($deck as $card) {
            if (! is_array($card) || ! isset($card['id'], $card['rank'], $card['rank_label'], $card['suit'], $card['color'])) {
                throw new InvalidArgumentException('Every card must have a complete canonical identity.');
            }

            $suit = $card['suit'];
            $rank = $card['rank'];
            if (! in_array($suit, self::SUITS, true) || ! is_int($rank) || $rank < 1 || $rank > 13) {
                throw new InvalidArgumentException('The deck contains an invalid suit or rank.');
            }

            $expectedId = $suit.'-'.match ($rank) {
                1 => 'A', 11 => 'J', 12 => 'Q', 13 => 'K', default => (string) $rank,
            };
            $expectedLabel = match ($rank) {
                1 => 'A', 11 => 'J', 12 => 'Q', 13 => 'K', default => (string) $rank,
            };
            $expectedColor = in_array($suit, ['hearts', 'diamonds'], true) ? 'red' : 'black';
            if ($card['id'] !== $expectedId || $card['rank_label'] !== $expectedLabel || $card['color'] !== $expectedColor || isset($seen[$expectedId])) {
                throw new InvalidArgumentException('The deck contains a duplicate or inconsistent card identity.');
            }
            $seen[$expectedId] = true;
        }

        if (count($seen) !== 52) {
            throw new InvalidArgumentException('The deck must contain every standard card exactly once.');
        }
    }

    public static function assertState(array $state): void
    {
        foreach (['stock', 'waste', 'tableau', 'foundations'] as $key) {
            if (! isset($state[$key]) || ! is_array($state[$key])) {
                throw new InvalidArgumentException('The game state is malformed.');
            }
        }

        if (count($state['tableau']) !== 7 || count($state['foundations']) !== 4) {
            throw new InvalidArgumentException('The game state has an invalid pile count.');
        }

        if (! in_array($state['draw_mode'] ?? null, ['draw-one', 'draw-three'], true)
            || ! is_int($state['moves'] ?? null)
            || $state['moves'] < 0
            || ! in_array($state['status'] ?? null, ['active', 'won'], true)) {
            throw new InvalidArgumentException('The game state has invalid mode, move count or status metadata.');
        }

        $cards = [];
        $collect = static function (array $pile, string $pileType) use (&$cards): void {
            $faceUpSeen = false;
            $previousFaceUp = null;
            foreach ($pile as $card) {
                if (! is_array($card) || ! isset($card['id'], $card['rank'], $card['rank_label'], $card['suit'], $card['color'], $card['face_up'])) {
                    throw new InvalidArgumentException('The game contains a malformed card.');
                }
                $suit = $card['suit'];
                $rank = $card['rank'];
                if (! in_array($suit, self::SUITS, true) || ! is_int($rank) || $rank < 1 || $rank > 13) {
                    throw new InvalidArgumentException('The game contains an invalid card identity.');
                }
                $expectedId = $suit.'-'.match ($rank) {
                    1 => 'A', 11 => 'J', 12 => 'Q', 13 => 'K', default => (string) $rank,
                };
                $expectedLabel = match ($rank) {
                    1 => 'A', 11 => 'J', 12 => 'Q', 13 => 'K', default => (string) $rank,
                };
                $expectedColor = in_array($suit, ['hearts', 'diamonds'], true) ? 'red' : 'black';
                if ($card['id'] !== $expectedId || $card['rank_label'] !== $expectedLabel || $card['color'] !== $expectedColor || ! is_bool($card['face_up'])) {
                    throw new InvalidArgumentException('The game contains an inconsistent card identity or face state.');
                }
                if (isset($cards[$card['id']])) {
                    throw new InvalidArgumentException('A physical card appears in more than one pile.');
                }
                if ($pileType === 'stock' && $card['face_up'] !== false) {
                    throw new InvalidArgumentException('Stock cards must remain face down.');
                }
                if ($pileType === 'waste' && $card['face_up'] !== true) {
                    throw new InvalidArgumentException('Waste cards must be face up.');
                }
                if ($pileType === 'tableau') {
                    if ($faceUpSeen && $card['face_up'] === false) {
                        throw new InvalidArgumentException('Face-down tableau cards must precede face-up cards.');
                    }
                    if ($card['face_up'] === true) {
                        if ($previousFaceUp !== null
                            && ($previousFaceUp['rank'] !== $card['rank'] + 1
                                || $previousFaceUp['color'] === $card['color'])) {
                            throw new InvalidArgumentException('Face-up tableau runs must descend and alternate colours.');
                        }
                        $faceUpSeen = true;
                        $previousFaceUp = $card;
                    }
                }
                $cards[$card['id']] = true;
            }
        };

        $collect($state['stock'], 'stock');
        $collect($state['waste'], 'waste');
        foreach ($state['tableau'] as $pile) {
            if (! is_array($pile)) {
                throw new InvalidArgumentException('The tableau contains an invalid pile.');
            }
            $collect($pile, 'tableau');
            if ($pile !== [] && ! $pile[array_key_last($pile)]['face_up']) {
                throw new InvalidArgumentException('A non-empty tableau column must expose its top card.');
            }
        }

        foreach (self::SUITS as $suit) {
            $pile = $state['foundations'][$suit] ?? null;
            if (! is_array($pile) || count($pile) > 13) {
                throw new InvalidArgumentException('The foundations are malformed.');
            }
            foreach ($pile as $index => $card) {
                if (($card['suit'] ?? null) !== $suit || ($card['rank'] ?? null) !== $index + 1 || ($card['face_up'] ?? null) !== true) {
                    throw new InvalidArgumentException('A foundation must contain a valid ascending same-suit sequence.');
                }
                $collect([$card], 'foundation');
            }
        }

        if (count($cards) !== 52) {
            throw new InvalidArgumentException('The game state must conserve all 52 cards.');
        }
    }
}
