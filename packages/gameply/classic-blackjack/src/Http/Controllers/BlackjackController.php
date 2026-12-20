<?php

declare(strict_types=1);

namespace Gameply\ClassicBlackjack\Http\Controllers;

use Gameply\ClassicBlackjack\Domain\HandValue;
use Gameply\ClassicBlackjack\Models\BlackjackHand;
use Gameply\ClassicBlackjack\Services\BlackjackHandService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class BlackjackController
{
    public function index(): View
    {
        return view('classic-blackjack::game');
    }

    public function current(Request $request): JsonResponse
    {
        $playerId = (string) $request->user()->getAuthIdentifier();
        $hand = BlackjackHand::query()
            ->where('player_id', $playerId)
            ->latest('id')
            ->first();

        return response()->json([
            'data' => $hand === null ? null : $this->present($hand),
            'history' => $this->historyFor($playerId),
        ]);
    }

    public function store(Request $request, BlackjackHandService $service): JsonResponse
    {
        $hand = $service->createHand((string) $request->user()->getAuthIdentifier());

        return response()->json(['data' => $this->present($hand)], 201);
    }

    public function show(Request $request, BlackjackHand $hand): JsonResponse
    {
        abort_unless((string) $hand->player_id === (string) $request->user()->getAuthIdentifier(), 404);

        return response()->json(['data' => $this->present($hand)]);
    }

    public function action(Request $request, BlackjackHand $hand, BlackjackHandService $service): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:hit,stand,double'],
            'idempotency_key' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'state_version' => ['required', 'integer', 'min:1'],
        ]);

        $updated = $service->applyAction(
            $hand,
            (string) $request->user()->getAuthIdentifier(),
            $validated['action'],
            $validated['idempotency_key'],
            (int) $validated['state_version'],
        );

        return response()->json(['data' => $this->present($updated)]);
    }

    private function historyFor(string $playerId): array
    {
        return BlackjackHand::query()
            ->where('player_id', $playerId)
            ->where('status', 'settled')
            ->latest('id')
            ->limit(10)
            ->get(['uuid', 'result', 'score_awarded', 'settled_at'])
            ->toArray();
    }

    private function present(BlackjackHand $hand): array
    {
        $settled = $hand->status === 'settled';
        $dealerCards = $settled ? $hand->dealer_cards : array_slice($hand->dealer_cards, 0, 1);

        return [
            'id' => $hand->getKey(),
            'uuid' => $hand->uuid,
            'status' => $hand->status,
            'player_cards' => $hand->player_cards,
            'dealer_cards' => $dealerCards,
            'dealer_hole_hidden' => $settled === false,
            'player_value' => HandValue::calculate($hand->player_cards),
            'dealer_value' => $settled ? HandValue::calculate($hand->dealer_cards) : null,
            'deck_commitment' => $hand->deck_commitment,
            'revealed_deck' => $settled ? $hand->deck : null,
            'state_version' => (int) $hand->state_version,
            'result' => $hand->result,
            'score_awarded' => (int) $hand->score_awarded,
            'score_multiplier' => (int) $hand->score_multiplier,
            'settled_at' => $hand->settled_at,
        ];
    }
}
