<?php

declare(strict_types=1);

namespace Gameply\RoyalRoulette\Http\Controllers;

use Gameply\RoyalRoulette\Models\RouletteRound;
use Gameply\RoyalRoulette\Services\RouletteRoundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class RouletteRoundController
{
    public function store(Request $request, RouletteRoundService $service): JsonResponse
    {
        Gate::authorize('royal-roulette.manage');

        $round = $service->createRound((int) config('royal-roulette.round_duration_seconds', 60), (string) $request->user()->getAuthIdentifier());

        return response()->json(['data' => [
            'uuid' => $round->uuid, 'status' => $round->status,
            'commitment' => $round->commitment, 'opens_at' => $round->opens_at, 'closes_at' => $round->closes_at,
        ]], 201);
    }

    public function current(Request $request): JsonResponse
    {
        $recentResults = RouletteRound::query()
            ->where('status', 'resolved')
            ->latest('id')
            ->limit(10)
            ->get(['uuid', 'result', 'resolved_at']);

        $round = RouletteRound::query()->latest('id')->first();

        if ($round === null) {
            return response()->json([
                'data' => null,
                'recent_results' => $recentResults,
            ]);
        }

        $prediction = $round->predictions()
            ->where('player_id', (string) $request->user()->getAuthIdentifier())
            ->first();

        return response()->json(['data' => [
            'id' => $round->getKey(),
            'prediction_submitted' => $prediction !== null,
            'prediction' => $prediction === null ? null : [
                'selections' => $prediction->selections,
                'outcomes' => $round->status === 'resolved' ? $prediction->outcomes : null,
            ],
            'uuid' => $round->uuid,
            'status' => $round->status,
            'commitment' => $round->commitment,
            'opens_at' => $round->opens_at,
            'closes_at' => $round->closes_at,
            'result' => $round->status === 'resolved' ? $round->result : null,
            'revealed_seed' => $round->status === 'resolved' ? $round->secret_seed : null,
        ], 'recent_results' => $recentResults]);
    }

    public function show(RouletteRound $round): JsonResponse
    {
        return response()->json(['data' => [
            'uuid' => $round->uuid, 'status' => $round->status, 'commitment' => $round->commitment,
            'opens_at' => $round->opens_at, 'closes_at' => $round->closes_at,
            'result' => $round->status === 'resolved' ? $round->result : null,
            'revealed_seed' => $round->status === 'resolved' ? $round->secret_seed : null,
        ]]);
    }

    public function resolve(Request $request, RouletteRound $round, RouletteRoundService $service): JsonResponse
    {
        Gate::authorize('royal-roulette.manage');

        $resolved = $service->resolve($round, (string) $request->user()->getAuthIdentifier());

        return response()->json(['data' => [
            'uuid' => $resolved->uuid, 'status' => $resolved->status,
            'result' => $resolved->result, 'revealed_seed' => $resolved->secret_seed,
            'commitment' => $resolved->commitment,
        ]]);
    }

    public function predict(Request $request, RouletteRound $round, RouletteRoundService $service): JsonResponse
    {
        $validated = $request->validate([
            'idempotency_key' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'selections' => ['required', 'array', 'min:1'],
            'selections.*' => ['required', 'array:type,value'],
            'selections.*.type' => ['required', 'in:number,color,parity,range,dozen,column'],
            'selections.*.value' => ['required'],
        ]);

        $prediction = $service->submitPrediction(
            $round, (string) $request->user()->getAuthIdentifier(),
            $validated['idempotency_key'], $validated['selections'],
            (int) config('royal-roulette.max_selections_per_player', 12),
        );

        return response()->json(['data' => $prediction], 201);
    }
}
