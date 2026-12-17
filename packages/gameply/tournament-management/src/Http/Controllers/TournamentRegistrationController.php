<?php

namespace Gameply\TournamentManagement\Http\Controllers;

use Gameply\TournamentManagement\Models\Tournament;
use Gameply\TournamentManagement\Services\TournamentManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class TournamentRegistrationController
{
    public function store(Tournament $tournament, TournamentManager $manager): JsonResponse
    {
        Gate::authorize('register-for-tournament', $tournament);

        $user = auth()->user();

        abort_unless($user !== null, 401);

        $displayName = $user->name ?? $user->username ?? (string) $user->getAuthIdentifier();

        $participant = $manager->registerParticipant(
            $tournament->id,
            (string) $user->getAuthIdentifier(),
            (string) $displayName,
        );

        return response()->json(['data' => $participant], 201);
    }
}
