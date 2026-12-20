<?php

declare(strict_types=1);

namespace Gameply\ThreeCardPoker\Domain;

final class DecisionScorer
{
    public static function score(string $decision, bool $dealerQualifies, int $comparison): array
    {
        if ($decision === 'fold') {
            $goodFold = $dealerQualifies && $comparison < 0;

            return [
                'outcome' => $goodFold ? 'good_fold' : 'bad_fold',
                'score_key' => $goodFold ? 'fold_good' : 'fold_bad',
            ];
        }

        if ($dealerQualifies === false) {
            return ['outcome' => 'dealer_not_qualified', 'score_key' => 'continue_dealer_not_qualified'];
        }

        if ($comparison > 0) {
            return ['outcome' => 'player_win', 'score_key' => 'continue_player_win'];
        }

        if ($comparison === 0) {
            return ['outcome' => 'tie', 'score_key' => 'continue_tie'];
        }

        return ['outcome' => 'player_loss', 'score_key' => 'continue_player_loss'];
    }
}
