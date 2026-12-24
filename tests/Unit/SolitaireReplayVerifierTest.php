<?php

declare(strict_types=1);

namespace Tests\Unit;

use Gameply\SolitaireClassic\Domain\SolitaireDeck;
use Gameply\SolitaireClassic\Domain\SolitaireReplayVerifier;
use Gameply\SolitaireClassic\Domain\SolitaireRules;
use PHPUnit\Framework\TestCase;

require_once __DIR__.'/../../packages/gameply/solitaire-classic/src/Domain/SolitaireDeck.php';
require_once __DIR__.'/../../packages/gameply/solitaire-classic/src/Domain/SolitaireStateValidator.php';
require_once __DIR__.'/../../packages/gameply/solitaire-classic/src/Domain/SolitaireRules.php';
require_once __DIR__.'/../../packages/gameply/solitaire-classic/src/Domain/SolitaireReplayVerifier.php';

final class SolitaireReplayVerifierTest extends TestCase
{
    public function test_replay_verifies_deck_commitment_draw_and_undo(): void
    {
        $uuid = 'solitaire-test-game';
        $nonce = str_repeat('a', 64);
        $deck = SolitaireDeck::ordered();
        $initial = SolitaireRules::newState($deck, 'draw-one');
        $drawn = SolitaireRules::draw($initial);
        $commitment = SolitaireDeck::commitment($uuid, $nonce, $deck);
        $moves = [
            [
                'action_type' => 'draw',
                'source' => 'stock',
                'destination' => 'waste',
                'card_ids' => [$drawn['waste'][0]['id']],
                'before_state' => $initial,
                'after_state' => $drawn,
                'before_hash' => hash('sha256', json_encode($initial, JSON_THROW_ON_ERROR)),
                'after_hash' => hash('sha256', json_encode($drawn, JSON_THROW_ON_ERROR)),
            ],
            [
                'action_type' => 'undo',
                'source' => null,
                'destination' => null,
                'card_ids' => [],
                'before_state' => $drawn,
                'after_state' => $initial,
                'before_hash' => hash('sha256', json_encode($drawn, JSON_THROW_ON_ERROR)),
                'after_hash' => hash('sha256', json_encode($initial, JSON_THROW_ON_ERROR)),
            ],
        ];

        $result = SolitaireReplayVerifier::verify($uuid, $nonce, $deck, $initial, $moves, $initial, $commitment);

        self::assertTrue($result['valid']);
        self::assertSame(2, $result['verified_moves']);
        self::assertFalse($result['won']);
    }

    public function test_replay_rejects_a_tampered_transition_hash(): void
    {
        $uuid = 'solitaire-test-game';
        $nonce = str_repeat('b', 64);
        $deck = SolitaireDeck::ordered();
        $initial = SolitaireRules::newState($deck, 'draw-one');
        $drawn = SolitaireRules::draw($initial);
        $moves = [[
            'action_type' => 'draw',
            'source' => 'stock',
            'destination' => 'waste',
            'card_ids' => [$drawn['waste'][0]['id']],
            'before_state' => $initial,
            'after_state' => $drawn,
            'before_hash' => str_repeat('0', 64),
            'after_hash' => hash('sha256', json_encode($drawn, JSON_THROW_ON_ERROR)),
        ]];

        $result = SolitaireReplayVerifier::verify(
            $uuid,
            $nonce,
            $deck,
            $initial,
            $moves,
            $drawn,
            SolitaireDeck::commitment($uuid, $nonce, $deck),
        );

        self::assertFalse($result['valid']);
        self::assertSame('move_before_state_mismatch', $result['reason']);
    }
}
