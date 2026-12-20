<?php

declare(strict_types=1);

namespace Gameply\VideoPoker\Http\Controllers;

use Gameply\VideoPoker\Models\VideoPokerRound;
use Gameply\VideoPoker\Services\VideoPokerRoundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class VideoPokerController
{
    public function index(): View
    {
        return view('video-poker::game');
    }

    public function current(Request $request): JsonResponse
    {
        $playerId = (string) $request->user()->getAuthIdentifier();
        $round = VideoPokerRound::query()
            ->where('player_id', $playerId)
            ->latest('id')
            ->first();

        return response()->json([
            'data' => $round === null ? null : $this->present($round),
            'history' => VideoPokerRound::query()
                ->where('player_id', $playerId)
                ->where('status', 'settled')
                ->latest('id')
                ->limit(10)
                ->get(['uuid', 'hand_category', 'score_awarded', 'settled_at']),
        ]);
    }

    public function store(Request $request, VideoPokerRoundService $service): JsonResponse
    {
        $round = $service->createRound((string) $request->user()->getAuthIdentifier());

        return response()->json(['data' => $this->present($round)], 201);
    }

    public function show(Request $request, VideoPokerRound $round): JsonResponse
    {
        abort_unless((string) $round->player_id === (string) $request->user()->getAuthIdentifier(), 404);

        return response()->json(['data' => $this->present($round)]);
    }

    public function draw(Request $request, VideoPokerRound $round, VideoPokerRoundService $service): JsonResponse
    {
        $validated = $request->validate([
            'held_positions' => ['required', 'array', 'max:5'],
            'held_positions.*' => ['required', 'integer', 'between:0,4'],
            'idempotency_key' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'state_version' => ['required', 'integer', 'min:1'],
        ]);

        $updated = $service->draw(
            $round,
            (string) $request->user()->getAuthIdentifier(),
            $validated['held_positions'],
            $validated['idempotency_key'],
            (int) $validated['state_version'],
        );

        return response()->json(['data' => $this->present($updated)]);
    }

    private function present(VideoPokerRound $round): array
    {
        $settled = $round->status === 'settled';

        return [
            'id' => $round->getKey(),
            'uuid' => $round->uuid,
            'status' => $round->status,
            'initial_cards' => $round->initial_cards,
            'final_cards' => $round->final_cards,
            'held_positions' => $round->held_positions,
            'deck_commitment' => $round->deck_commitment,
            'revealed_deck' => $settled ? $round->deck : null,
            'hand_category' => $round->hand_category,
            'score_awarded' => (int) $round->score_awarded,
            'state_version' => (int) $round->state_version,
            'settled_at' => $round->settled_at,
        ];
    }
}
