<?php

declare(strict_types=1);

namespace Gameply\RummyArena\Http\Controllers;

use Gameply\RummyArena\Models\RummyArenaMove;
use Gameply\RummyArena\Models\RummyArenaRound;
use Gameply\RummyArena\Services\RummyRoundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class RummyArenaController
{
    public function index(): View
    {
        return view('rummy-arena::game');
    }

    public function current(Request $request): JsonResponse
    {
        $playerId = (string) $request->user()->getAuthIdentifier();
        $round = RummyArenaRound::query()
            ->where('player_id', $playerId)
            ->latest('id')
            ->first();

        return response()->json([
            'data' => $round === null ? null : $this->present($round),
            'history' => RummyArenaRound::query()
                ->where('player_id', $playerId)
                ->where('status', 'resolved')
                ->latest('id')
                ->limit(10)
                ->get(['uuid', 'winner', 'score_awarded', 'turn_count', 'resolved_at']),
        ]);
    }

    public function store(Request $request, RummyRoundService $service): JsonResponse
    {
        $round = $service->createRound((string) $request->user()->getAuthIdentifier());

        return response()->json(['data' => $this->present($round)], 201);
    }

    public function show(Request $request, RummyArenaRound $round): JsonResponse
    {
        abort_unless((string) $round->player_id === (string) $request->user()->getAuthIdentifier(), 404);

        return response()->json(['data' => $this->present($round)]);
    }

    public function draw(Request $request, RummyArenaRound $round, RummyRoundService $service): JsonResponse
    {
        abort_unless((string) $round->player_id === (string) $request->user()->getAuthIdentifier(), 404);

        $validated = $request->validate([
            'source' => ['required', 'string', 'in:stock,discard'],
            'idempotency_key' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'state_version' => ['required', 'integer', 'min:1'],
        ]);

        $updated = $service->draw(
            $round,
            (string) $request->user()->getAuthIdentifier(),
            $validated['source'],
            $validated['idempotency_key'],
            (int) $validated['state_version'],
        );

        return response()->json(['data' => $this->present($updated)]);
    }

    public function discard(Request $request, RummyArenaRound $round, RummyRoundService $service): JsonResponse
    {
        abort_unless((string) $round->player_id === (string) $request->user()->getAuthIdentifier(), 404);

        $validated = $request->validate([
            'card_id' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'declare' => ['sometimes', 'boolean'],
            'idempotency_key' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'state_version' => ['required', 'integer', 'min:1'],
        ]);

        $updated = $service->discard(
            $round,
            (string) $request->user()->getAuthIdentifier(),
            $validated['card_id'],
            (bool) ($validated['declare'] ?? false),
            $validated['idempotency_key'],
            (int) $validated['state_version'],
        );

        return response()->json(['data' => $this->present($updated)]);
    }

    private function present(RummyArenaRound $round): array
    {
        $resolved = $round->status === 'resolved';
        $data = [
            'id' => $round->getKey(),
            'uuid' => $round->uuid,
            'status' => $round->status,
            'player_hand' => $round->player_hand,
            'opponent_hand' => $resolved ? $round->opponent_hand : null,
            'wild_indicator' => $round->wild_indicator,
            'initial_discard_id' => $round->initial_discard_id,
            'wild_rank' => $round->wild_rank,
            'discard_pile' => $round->discard_pile,
            'stock_count' => count($round->stock),
            'turn_count' => (int) $round->turn_count,
            'draw_source' => $round->draw_source,
            'drawn_card_id' => $round->drawn_card_id,
            'state_version' => (int) $round->state_version,
            'commitment' => $round->commitment,
            'winner' => $round->winner,
            'score_awarded' => (int) $round->score_awarded,
            'resolved_at' => $round->resolved_at,
            'revealed_deck' => $resolved ? $round->deck : null,
            'revealed_stock' => $resolved ? $round->stock : null,
            'nonce' => $resolved ? $round->nonce : null,
            'bot_seed' => $resolved ? $round->bot_seed : null,
        ];

        if ($resolved) {
            $data['move_history'] = RummyArenaMove::query()
                ->where('round_id', $round->getKey())
                ->orderBy('id')
                ->get(['actor_id', 'move_type', 'card_id', 'source', 'metadata']);
        }

        return $data;
    }
}
