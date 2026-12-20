<?php

declare(strict_types=1);

namespace Gameply\DragonTiger\Http\Controllers;

use Gameply\DragonTiger\Models\DragonTigerRound;
use Gameply\DragonTiger\Services\DragonTigerRoundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class DragonTigerController
{
    public function index(): View
    {
        return view('dragon-tiger::game');
    }

    public function current(Request $request): JsonResponse
    {
        $playerId = (string) $request->user()->getAuthIdentifier();
        $round = DragonTigerRound::query()
            ->where('player_id', $playerId)
            ->latest('id')
            ->first();

        return response()->json([
            'data' => $round === null ? null : $this->present($round),
            'history' => DragonTigerRound::query()
                ->where('player_id', $playerId)
                ->where('status', 'resolved')
                ->latest('id')
                ->limit(10)
                ->get(['uuid', 'prediction', 'winner', 'matched', 'score_awarded', 'resolved_at']),
        ]);
    }

    public function store(Request $request, DragonTigerRoundService $service): JsonResponse
    {
        $round = $service->createRound((string) $request->user()->getAuthIdentifier());

        return response()->json(['data' => $this->present($round)], 201);
    }

    public function show(Request $request, DragonTigerRound $round): JsonResponse
    {
        abort_unless((string) $round->player_id === (string) $request->user()->getAuthIdentifier(), 404);

        return response()->json(['data' => $this->present($round)]);
    }

    public function predict(Request $request, DragonTigerRound $round, DragonTigerRoundService $service): JsonResponse
    {
        $validated = $request->validate([
            'prediction' => ['required', 'string', 'in:dragon,tiger,tie'],
            'idempotency_key' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'state_version' => ['required', 'integer', 'min:1'],
        ]);

        $updated = $service->predict(
            $round,
            (string) $request->user()->getAuthIdentifier(),
            $validated['prediction'],
            $validated['idempotency_key'],
            (int) $validated['state_version'],
        );

        return response()->json(['data' => $this->present($updated)]);
    }

    private function present(DragonTigerRound $round): array
    {
        $resolved = $round->status === 'resolved';

        return [
            'id' => $round->getKey(),
            'uuid' => $round->uuid,
            'status' => $round->status,
            'commitment' => $round->commitment,
            'dragon_card' => $resolved ? $round->dragon_card : null,
            'tiger_card' => $resolved ? $round->tiger_card : null,
            'revealed_deck' => $resolved ? $round->deck : null,
            'nonce' => $resolved ? $round->nonce : null,
            'prediction' => $round->prediction,
            'winner' => $round->winner,
            'dragon_rank' => $round->dragon_rank,
            'tiger_rank' => $round->tiger_rank,
            'matched' => $round->matched,
            'score_awarded' => (int) $round->score_awarded,
            'state_version' => (int) $round->state_version,
            'resolved_at' => $round->resolved_at,
        ];
    }
}
