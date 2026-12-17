<?php

namespace Gameply\TournamentManagement\Http\Controllers;

use Gameply\TournamentManagement\Models\Tournament;
use Gameply\TournamentManagement\Services\TournamentManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TournamentController
{
    public function store(Request $request, TournamentManager $manager): JsonResponse
    {
        Gate::authorize('manage-tournaments');

        $tournament = $manager->create($request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:10000'],
            'max_participants' => ['nullable', 'integer', 'min:2', 'max:100000'],
            'minimum_participants' => ['nullable', 'integer', 'min:2', 'max:100000'],
            'registration_opens_at' => ['nullable', 'date'],
            'registration_closes_at' => ['nullable', 'date', 'after_or_equal:registration_opens_at'],
            'starts_at' => ['nullable', 'date', 'after_or_equal:registration_closes_at'],
            'settings' => ['nullable', 'array'],
        ]));

        return response()->json(['data' => $tournament], 201);
    }

    public function openRegistration(Tournament $tournament, TournamentManager $manager): JsonResponse
    {
        Gate::authorize('manage-tournaments', $tournament);

        return response()->json(['data' => $manager->openRegistration($tournament->id)]);
    }

    public function start(Tournament $tournament, TournamentManager $manager): JsonResponse
    {
        Gate::authorize('manage-tournaments', $tournament);

        return response()->json(['data' => $manager->start($tournament->id)]);
    }

    public function generateBracket(Tournament $tournament, TournamentManager $manager): JsonResponse
    {
        Gate::authorize('manage-tournaments', $tournament);

        return response()->json(['data' => $manager->generateSingleEliminationBracket($tournament->id)]);
    }

    public function complete(Tournament $tournament, TournamentManager $manager): JsonResponse
    {
        Gate::authorize('manage-tournaments', $tournament);

        return response()->json(['data' => $manager->complete($tournament->id)]);
    }

    public function cancel(Tournament $tournament, TournamentManager $manager): JsonResponse
    {
        Gate::authorize('manage-tournaments', $tournament);

        return response()->json(['data' => $manager->cancel($tournament->id)]);
    }
}
