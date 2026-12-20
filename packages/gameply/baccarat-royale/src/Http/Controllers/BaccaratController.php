<?php

declare(strict_types=1);

namespace Gameply\BaccaratRoyale\Http\Controllers;

use Gameply\BaccaratRoyale\Models\BaccaratRound;
use Gameply\BaccaratRoyale\Services\BaccaratRoundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class BaccaratController
{
    public function index(): View
    {
        return view('baccarat-royale::game');
    }

    public function current(Request $request): JsonResponse
    {
        $playerId = (string) $request->user()->getAuthIdentifier();
        $round = BaccaratRound::query()
            ->where('player_id', $playerId)
            ->latest('id')
            ->first();

        return response()->json([
            'data' => $round === null ? null : $this->present($round),
            'history' => BaccaratRound::query()
                ->where('player_id', $playerId)
                ->where('status', 'settled')
                ->latest('id')
                ->limit(10)
                ->get(['uuid', 'prediction', 'outcome', 'score_awarded', 'settled_at']),
        ]);
    }

    public function store(Request $request, BaccaratRoundService $service): JsonResponse
    {
        $round = $service->createRound((string) $request->user()->getAuthIdentifier());

        return response()->json(['data' => $this->present($round)], 201);
    }

    public function show(Request $request, BaccaratRound $round): JsonResponse
    {
        abort_unless((string) $round->player_id === (string) $request->user()->getAuthIdentifier(), 404);

        return response()->json(['data' => $this->present($round)]);
    }

    public function predict(Request $request, BaccaratRound $round, BaccaratRoundService $service): JsonResponse
    {
        $validated = $request->validate([
            'prediction' => ['required', 'in:player,banker,tie'],
            'idempotency_key' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'state_version' => ['required', 'integer', 'min:1'],
        ]);

        $updated = $service->submitPrediction(
            $round,
            (string) $request->user()->getAuthIdentifier(),
            $validated['prediction'],
            $validated['idempotency_key'],
            (int) $validated['state_version'],
        );

        return response()->json(['data' => $this->present($updated)]);
    }

    private function present(BaccaratRound $round): array
    {
        $settled = $round->status === 'settled';

        return [
            'id' => $round->getKey(),
            'uuid' => $round->uuid,
            'status' => $round->status,
            'prediction' => $round->prediction,
            'player_cards' => $round->player_cards,
            'banker_cards' => $round->banker_cards,
            'shoe_commitment' => $round->shoe_commitment,
            'revealed_shoe' => $settled ? $round->shoe : null,
            'draw_index' => (int) $round->draw_index,
            'player_total' => $round->player_total,
            'banker_total' => $round->banker_total,
            'outcome' => $round->outcome,
            'score_awarded' => (int) $round->score_awarded,
            'state_version' => (int) $round->state_version,
            'settled_at' => $round->settled_at,
        ];
    }
}
