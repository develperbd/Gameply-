<?php

declare(strict_types=1);

namespace Gameply\SolitaireClassic\Domain;

use InvalidArgumentException;

final class SolitaireRules
{
    public static function newState(array $deck, string $drawMode): array
    {
        SolitaireStateValidator::assertDeck($deck);

        if (! in_array($drawMode, ['draw-one', 'draw-three'], true)) {
            throw new InvalidArgumentException('Unsupported draw mode.');
        }

        if (count($deck) !== 52 || count(array_unique(array_column($deck, 'id'))) !== 52) {
            throw new InvalidArgumentException('A game requires 52 unique physical cards.');
        }

        $remaining = array_map(static function (array $card): array {
            $card['face_up'] = false;

            return $card;
        }, array_values($deck));
        $tableau = [];

        for ($column = 0; $column < 7; $column++) {
            $pile = [];

            for ($row = 0; $row <= $column; $row++) {
                $card = array_pop($remaining);
                $card['face_up'] = $row === $column;
                $pile[] = $card;
            }

            $tableau[] = $pile;
        }

        $state = [
            'draw_mode' => $drawMode,
            'stock' => array_values($remaining),
            'waste' => [],
            'tableau' => $tableau,
            'foundations' => [
                'clubs' => [], 'diamonds' => [], 'hearts' => [], 'spades' => [],
            ],
            'moves' => 0,
            'status' => 'active',
        ];

        SolitaireStateValidator::assertState($state);

        return $state;
    }

    public static function draw(array $state): array
    {
        self::assertActive($state);
        SolitaireStateValidator::assertState($state);

        if ($state['stock'] === []) {
            if ($state['waste'] === []) {
                throw new InvalidArgumentException('No cards remain in the stock or waste.');
            }

            $state['stock'] = array_reverse(array_map(
                static function (array $card): array {
                    $card['face_up'] = false;

                    return $card;
                },
                $state['waste'],
            ));
            $state['waste'] = [];
            $state['moves']++;
            SolitaireStateValidator::assertState($state);

            return $state;
        }

        $count = $state['draw_mode'] === 'draw-three' ? 3 : 1;

        for ($i = 0; $i < $count && $state['stock'] !== []; $i++) {
            $card = array_pop($state['stock']);
            $card['face_up'] = true;
            $state['waste'][] = $card;
        }

        $state['moves']++;
        SolitaireStateValidator::assertState($state);

        return $state;
    }

    public static function move(array $state, string $source, string $destination, ?string $cardId = null, bool $allowFoundationReturn = false): array
    {
        self::assertActive($state);
        SolitaireStateValidator::assertState($state);
        [$sourceType, $sourceIndex] = self::parsePile($source);
        [$destinationType, $destinationIndex] = self::parsePile($destination);

        if ($source === $destination || $destinationType === 'stock' || $destinationType === 'waste'
            || ($sourceType === 'foundation' && (! $allowFoundationReturn || $destinationType === 'foundation'))) {
            throw new InvalidArgumentException('Invalid move destination.');
        }

        $cards = self::sourceCards($state, $sourceType, $sourceIndex, $cardId);

        if ($cards === []) {
            throw new InvalidArgumentException('The selected card is not available.');
        }

        self::assertValidRun($cards);
        $moving = $cards[0];
        $target = self::topCard($state, $destinationType, $destinationIndex);

        if ($destinationType === 'tableau') {
            if ($target === null) {
                if ($moving['rank'] !== 13) {
                    throw new InvalidArgumentException('Only a King can start an empty tableau column.');
                }
            } elseif ($moving['rank'] !== $target['rank'] - 1 || $moving['color'] === $target['color']) {
                throw new InvalidArgumentException('Tableau cards must descend and alternate colors.');
            }
        } elseif ($destinationType === 'foundation') {
            if (count($cards) !== 1) {
                throw new InvalidArgumentException('Only one card can move to a foundation.');
            }

            $suit = (string) $destinationIndex;
            $foundation = $state['foundations'][$suit] ?? null;

            if ($foundation === null || $moving['suit'] !== $suit) {
                throw new InvalidArgumentException('A card can only move to its matching foundation.');
            }

            $expected = $foundation === [] ? 1 : $foundation[array_key_last($foundation)]['rank'] + 1;

            if ($moving['rank'] !== $expected) {
                throw new InvalidArgumentException('Foundation cards must ascend from Ace by suit.');
            }
        } else {
            throw new InvalidArgumentException('Unsupported destination pile.');
        }

        self::removeSourceCards($state, $sourceType, $sourceIndex, count($cards));
        if ($sourceType === 'tableau' && $state['tableau'][$sourceIndex] !== []) {
            $last = array_key_last($state['tableau'][$sourceIndex]);
            $state['tableau'][$sourceIndex][$last]['face_up'] = true;
        }

        foreach ($cards as $card) {
            $card['face_up'] = true;

            if ($destinationType === 'tableau') {
                $state['tableau'][$destinationIndex][] = $card;
            } else {
                $state['foundations'][$destinationIndex][] = $card;
            }
        }

        $state['moves']++;
        if (self::isWon($state)) {
            $state['status'] = 'won';
        }
        SolitaireStateValidator::assertState($state);

        return $state;
    }

    public static function isWon(array $state): bool
    {
        foreach ($state['foundations'] as $pile) {
            if (count($pile) !== 13) {
                return false;
            }
        }

        return true;
    }

    public static function legalMoves(array $state, bool $allowFoundationReturn = false): array
    {
        $moves = [];

        foreach ($state['tableau'] as $sourceIndex => $pile) {
            if ($pile === []) {
                continue;
            }

            foreach ($pile as $cardIndex => $card) {
                if (! $card['face_up'] || ! self::isValidRun(array_slice($pile, $cardIndex))) {
                    continue;
                }

                foreach ($state['tableau'] as $destinationIndex => $targetPile) {
                    if ($destinationIndex === $sourceIndex) {
                        continue;
                    }

                    $target = $targetPile === [] ? null : $targetPile[array_key_last($targetPile)];
                    if (($target === null && $card['rank'] === 13)
                        || ($target !== null && $card['rank'] === $target['rank'] - 1 && $card['color'] !== $target['color'])) {
                        $moves[] = [
                            'type' => 'move',
                            'source' => 'tableau:'.$sourceIndex,
                            'destination' => 'tableau:'.$destinationIndex,
                            'card_id' => $card['id'],
                        ];
                    }
                }

                if (count(array_slice($pile, $cardIndex)) === 1) {
                    $suit = $card['suit'];
                    $foundation = $state['foundations'][$suit];
                    $expected = $foundation === [] ? 1 : $foundation[array_key_last($foundation)]['rank'] + 1;

                    if ($card['rank'] === $expected) {
                        $moves[] = [
                            'type' => 'move',
                            'source' => 'tableau:'.$sourceIndex,
                            'destination' => 'foundation:'.$suit,
                            'card_id' => $card['id'],
                        ];
                    }
                }
            }
        }

        if ($state['waste'] !== []) {
            $card = $state['waste'][array_key_last($state['waste'])];
            foreach ($state['tableau'] as $destinationIndex => $targetPile) {
                $target = $targetPile === [] ? null : $targetPile[array_key_last($targetPile)];
                if (($target === null && $card['rank'] === 13)
                    || ($target !== null && $card['rank'] === $target['rank'] - 1 && $card['color'] !== $target['color'])) {
                    $moves[] = [
                        'type' => 'move',
                        'source' => 'waste:0',
                        'destination' => 'tableau:'.$destinationIndex,
                        'card_id' => $card['id'],
                    ];
                }
            }

            $foundation = $state['foundations'][$card['suit']];
            $expected = $foundation === [] ? 1 : $foundation[array_key_last($foundation)]['rank'] + 1;
            if ($card['rank'] === $expected) {
                $moves[] = [
                    'type' => 'move',
                    'source' => 'waste:0',
                    'destination' => 'foundation:'.$card['suit'],
                    'card_id' => $card['id'],
                ];
            }
        }

        if ($allowFoundationReturn) {
            foreach ($state['foundations'] as $suit => $foundation) {
                if ($foundation === []) {
                    continue;
                }

                $card = $foundation[array_key_last($foundation)];
                foreach ($state['tableau'] as $destinationIndex => $targetPile) {
                    $target = $targetPile === [] ? null : $targetPile[array_key_last($targetPile)];
                    if (($target === null && $card['rank'] === 13)
                        || ($target !== null && $card['rank'] === $target['rank'] - 1 && $card['color'] !== $target['color'])) {
                        $moves[] = [
                            'type' => 'move',
                            'source' => 'foundation:'.$suit,
                            'destination' => 'tableau:'.$destinationIndex,
                            'card_id' => $card['id'],
                        ];
                    }
                }
            }
        }

        return $moves;
    }

    public static function hint(array $state, bool $allowFoundationReturn = false): ?array
    {
        if (($state['status'] ?? null) !== 'active') {
            return null;
        }

        $moves = self::legalMoves($state, $allowFoundationReturn);
        if ($moves !== []) {
            return $moves[0];
        }

        if (($state['stock'] ?? []) !== []) {
            return ['type' => 'draw', 'source' => 'stock'];
        }

        if (($state['waste'] ?? []) !== []) {
            return ['type' => 'recycle', 'source' => 'waste'];
        }

        return null;
    }

    private static function assertActive(array $state): void
    {
        if (($state['status'] ?? null) !== 'active') {
            throw new InvalidArgumentException('This game is no longer active.');
        }
    }

    private static function parsePile(string $pile): array
    {
        $parts = explode(':', $pile, 2);
        $type = $parts[0] ?? '';
        $index = $parts[1] ?? '';

        if ($type === 'tableau' && ctype_digit($index) && (int) $index <= 6) {
            return [$type, (int) $index];
        }

        if ($type === 'waste' && $index === '0') {
            return [$type, 0];
        }

        if ($type === 'foundation' && in_array($index, ['clubs', 'diamonds', 'hearts', 'spades'], true)) {
            return [$type, $index];
        }

        throw new InvalidArgumentException('Unknown source or destination pile.');
    }

    private static function sourceCards(array $state, string $type, int|string $index, ?string $cardId): array
    {
        $pile = match ($type) {
            'tableau' => $state['tableau'][$index],
            'waste' => $state['waste'],
            'foundation' => $state['foundations'][$index],
            default => [],
        };

        if ($pile === []) {
            return [];
        }

        $top = array_key_last($pile);
        $selected = in_array($type, ['waste', 'foundation'], true) ? $top : null;

        if (in_array($type, ['waste', 'foundation'], true) && $cardId !== null && $pile[$top]['id'] !== $cardId) {
            return [];
        }

        if ($type === 'tableau') {
            foreach ($pile as $position => $card) {
                if ($card['id'] === $cardId) {
                    $selected = $position;
                    break;
                }
            }
        }

        if ($selected === null || ! $pile[$selected]['face_up']) {
            return [];
        }

        return array_values(array_slice($pile, $selected));
    }

    private static function assertValidRun(array $cards): void
    {
        if (! self::isValidRun($cards)) {
            throw new InvalidArgumentException('The selected tableau run is invalid.');
        }
    }

    private static function isValidRun(array $cards): bool
    {
        if ($cards === []) {
            return false;
        }

        for ($index = 0; $index < count($cards) - 1; $index++) {
            $upper = $cards[$index];
            $lower = $cards[$index + 1];

            if (! $upper['face_up'] || ! $lower['face_up']
                || $upper['rank'] !== $lower['rank'] + 1
                || $upper['color'] === $lower['color']) {
                return false;
            }
        }

        return true;
    }

    private static function topCard(array $state, string $type, int|string $index): ?array
    {
        $pile = match ($type) {
            'tableau' => $state['tableau'][$index],
            'foundation' => $state['foundations'][$index],
            default => [],
        };

        return $pile === [] ? null : $pile[array_key_last($pile)];
    }

    private static function removeSourceCards(array &$state, string $type, int|string $index, int $count): void
    {
        if ($type === 'tableau') {
            array_splice($state['tableau'][$index], -$count);
        } elseif ($type === 'waste') {
            array_pop($state['waste']);
        } elseif ($type === 'foundation') {
            array_pop($state['foundations'][$index]);
        }
    }
}
