<?php

declare(strict_types=1);

namespace Gameply\ThreeCardPoker\Http\Controllers;

use Gameply\ThreeCardPoker\Models\ThreeCardPokerRound;
use Gameply\ThreeCardPoker\Services\ThreeCardPokerRoundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ThreeCardPokerController
{
    public function index(): View
    {
        return view('three-card-poker::game');
    }

    public function current(Request $request): JsonResponse
    {
        $playerId = (string) $request->user()->getAuthIdentifier();
        $round = ThreeCardPokerRound::query()
            ->where('player_id', $playerId)
            ->latest('id')
            ->first();

        return response()->json([
            'data' => $round === null ? null : $this->present($round),
            'history' => ThreeCardPokerRound::query()
                ->where('player_id', $playerId)
                ->where('status', 'resolved')
                ->latest('id')
                ->limit(10)
                ->get(['uuid', 'decision', 'outcome', 'score_awarded', 'resolved_at']),
        ]);
    }

    public function store(Request $request, ThreeCardPokerRoundService $service): JsonResponse
    {
        $round = $service->createRound((string) $request->user()->getAuthIdentifier());

        return response()->json(['data' => $this->present($round)], 201);
    }

    public function show(Request $request, ThreeCardPokerRound $round): JsonResponse
    {
        abort_unless((string) $round->player_id === (string) $request->user()->getAuthIdentifier(), 404);

        return response()->json(['data' => $this->present($round)]);
    }

    public function decide(Request $request, ThreeCardPokerRound $round, ThreeCardPokerRoundService $service): JsonResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:continue,fold'],
            'idempotency_key' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'state_version' => ['required', 'integer', 'min:1'],
        ]);

        $updated = $service->decide(
            $round,
            (string) $request->user()->getAuthIdentifier(),
            $validated['decision'],
            $validated['idempotency_key'],
            (int) $validated['state_version'],
        );

        return response()->json(['data' => $this->present($updated)]);
    }

    private function present(ThreeCardPokerRound $round): array
    {
        $resolved = $round->status === 'resolved';

        return [
            'id' => $round->getKey(),
            'uuid' => $round->uuid,
            'status' => $round->status,
            'player_cards' => $round->player_cards,
            'dealer_up_card' => $round->dealer_up_card,
            'dealer_cards' => $resolved ? $round->dealer_cards : null,
            'deck_commitment' => $round->deck_commitment,
            'revealed_deck' => $resolved ? $round->deck : null,
            'decision' => $round->decision,
            'dealer_qualifies' => $round->dealer_qualifies,
            'player_category' => $round->player_category,
            'dealer_category' => $round->dealer_category,
            'outcome' => $round->outcome,
            'score_awarded' => (int) $round->score_awarded,
            'state_version' => (int) $round->state_version,
            'resolved_at' => $round->resolved_at,
        ];
    }
}
