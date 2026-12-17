<?php

namespace Gameply\TournamentManagement\Http\Controllers;

use Gameply\TournamentManagement\Models\TournamentMatch;
use Gameply\TournamentManagement\Services\TournamentManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TournamentMatchResultController
{
    public function store(Request $request, TournamentMatch $match, TournamentManager $manager): JsonResponse
    {
        Gate::authorize('record-tournament-results', $match);

        $data = $request->validate([
            'participant_one_score' => ['required', 'integer', 'min:0'],
            'participant_two_score' => ['required', 'integer', 'min:0'],
            'winner_participant_id' => ['required', 'integer', 'exists:'.config('tournament-management.table_prefix', 'gameply_').'tournament_participants,id'],
        ]);

        $result = $manager->recordMatchResult(
            $match->id,
            $data['participant_one_score'],
            $data['participant_two_score'],
            $data['winner_participant_id'],
        );

        return response()->json(['data' => $result]);
    }
}
