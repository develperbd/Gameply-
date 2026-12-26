<?php

declare(strict_types=1);

namespace Gameply\SolitaireClassic\Domain;

use Throwable;

final class SolitaireReplayVerifier
{
    public static function verify(
        string $gameUuid,
        string $nonce,
        array $deck,
        array $initialState,
        array $moves,
        array $finalState,
        string $commitment,
        bool $allowFoundationReturn = false,
    ): array {
        try {
            if (! hash_equals(SolitaireDeck::commitment($gameUuid, $nonce, $deck), $commitment)) {
                return ['valid' => false, 'reason' => 'deck_commitment_mismatch'];
            }

            SolitaireStateValidator::assertDeck($deck);
            $expectedInitial = SolitaireRules::newState($deck, (string) ($initialState['draw_mode'] ?? ''));

            if (! self::sameState($expectedInitial, $initialState)) {
                return ['valid' => false, 'reason' => 'initial_deal_mismatch'];
            }

            $current = $expectedInitial;
            $undoStack = [];
            $verifiedMoves = 0;

            foreach ($moves as $move) {
                $move = is_object($move) && method_exists($move, 'toArray') ? $move->toArray() : (array) $move;
                $before = $move['before_state'] ?? null;
                $after = $move['after_state'] ?? null;

                if (! is_array($before) || ! is_array($after)
                    || ! hash_equals((string) ($move['before_hash'] ?? ''), self::stateHash($current))
                    || ! self::sameState($before, $current)) {
                    return ['valid' => false, 'reason' => 'move_before_state_mismatch', 'verified_moves' => $verifiedMoves];
                }

                $type = $move['action_type'] ?? null;

                if ($type === 'draw' || $type === 'recycle') {
                    $expectedCardIds = $type === 'recycle'
                        ? array_column($current['waste'], 'id')
                        : array_column(array_slice($current['waste'], 0), 'id');
                    $undoStack[] = $current;
                    $next = SolitaireRules::draw($current);
                    if ($type === 'draw') {
                        $expectedCardIds = array_column(array_slice($next['waste'], count($current['waste'])), 'id');
                    }
                    if (($move['card_ids'] ?? []) !== $expectedCardIds) {
                        return ['valid' => false, 'reason' => 'draw_card_list_mismatch', 'verified_moves' => $verifiedMoves];
                    }
                    $current = $next;
                } elseif ($type === 'move') {
                    $cardIds = $move['card_ids'] ?? [];
                    if (! is_array($cardIds) || ! isset($cardIds[0])) {
                        return ['valid' => false, 'reason' => 'move_card_missing', 'verified_moves' => $verifiedMoves];
                    }
                    $undoStack[] = $current;
                    $next = SolitaireRules::move(
                        $current,
                        (string) $move['source'],
                        (string) $move['destination'],
                        (string) $cardIds[0],
                        $allowFoundationReturn,
                    );
                    if ($cardIds !== self::cardsAddedToDestination($current, $next, (string) $move['destination'])) {
                        return ['valid' => false, 'reason' => 'move_card_list_mismatch', 'verified_moves' => $verifiedMoves];
                    }
                    $current = $next;
                } elseif ($type === 'undo') {
                    if ($undoStack === []) {
                        return ['valid' => false, 'reason' => 'invalid_undo_sequence', 'verified_moves' => $verifiedMoves];
                    }
                    $current = array_pop($undoStack);
                } else {
                    return ['valid' => false, 'reason' => 'unknown_action_type', 'verified_moves' => $verifiedMoves];
                }

                SolitaireStateValidator::assertState($current);

                if (! self::sameState($current, $after)
                    || ! hash_equals((string) ($move['after_hash'] ?? ''), self::stateHash($current))) {
                    return ['valid' => false, 'reason' => 'move_after_state_mismatch', 'verified_moves' => $verifiedMoves];
                }

                $verifiedMoves++;
            }

            if (! self::sameState($current, $finalState)) {
                return ['valid' => false, 'reason' => 'final_state_mismatch', 'verified_moves' => $verifiedMoves];
            }

            return [
                'valid' => true,
                'reason' => null,
                'verified_moves' => $verifiedMoves,
                'won' => SolitaireRules::isWon($finalState),
                'commitment' => $commitment,
            ];
        } catch (Throwable) {
            return ['valid' => false, 'reason' => 'replay_validation_failed'];
        }
    }

    private static function cardsAddedToDestination(array $before, array $after, string $destination): array
    {
        [$type, $index] = explode(':', $destination, 2);
        $beforePile = $type === 'foundation'
            ? ($before['foundations'][$index] ?? [])
            : ($before['tableau'][(int) $index] ?? []);
        $afterPile = $type === 'foundation'
            ? ($after['foundations'][$index] ?? [])
            : ($after['tableau'][(int) $index] ?? []);

        return array_column(array_slice($afterPile, count($beforePile)), 'id');
    }

    private static function sameState(array $left, array $right): bool
    {
        return hash_equals(self::stateHash($left), self::stateHash($right));
    }

    private static function stateHash(array $state): string
    {
        return hash('sha256', json_encode($state, JSON_THROW_ON_ERROR));
    }
}
