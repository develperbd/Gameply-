<?php

declare(strict_types=1);

namespace Gameply\TeenPatti\Http\Controllers;

use Gameply\TeenPatti\Models\TeenPattiRound;
use Gameply\TeenPatti\Services\TeenPattiRoundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class TeenPattiController
{
    public function index(): View
    {
        return view('teen-patti::game');
    }

    public function current(Request $request): JsonResponse
    {
        $playerId = (string) $request->user()->getAuthIdentifier();
        $round = TeenPattiRound::query()
            ->where('player_id', $playerId)
            ->latest('id')
            ->first();

        return response()->json([
            'data' => $round === null ? null : $this->present($round),
            'history' => TeenPattiRound::query()
                ->where('player_id', $playerId)
                ->where('status', 'resolved')
                ->latest('id')
                ->limit(10)
                ->get(['uuid', 'decision', 'winner', 'outcome', 'score_awarded', 'resolved_at']),
        ]);
    }

    public function store(Request $request, TeenPattiRoundService $service): JsonResponse
    {
        $round = $service->createRound((string) $request->user()->getAuthIdentifier());

        return response()->json(['data' => $this->present($round)], 201);
    }

    public function show(Request $request, TeenPattiRound $round): JsonResponse
    {
        abort_unless((string) $round->player_id === (string) $request->user()->getAuthIdentifier(), 404);

        return response()->json(['data' => $this->present($round)]);
    }

    public function decide(Request $request, TeenPattiRound $round, TeenPattiRoundService $service): JsonResponse
    {
        abort_unless((string) $round->player_id === (string) $request->user()->getAuthIdentifier(), 404);

        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:showdown,fold'],
            'idempotency_key' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'state_version' => ['required', 'integer', 'min:1'],
        ]);

        $resolved = $service->decide(
            $round,
            (string) $request->user()->getAuthIdentifier(),
            $validated['decision'],
            $validated['idempotency_key'],
            (int) $validated['state_version'],
        );

        return response()->json(['data' => $this->present($resolved)]);
    }

    private function present(TeenPattiRound $round): array
    {
        $resolved = $round->status === 'resolved';

        return [
            'id' => $round->getKey(),
            'uuid' => $round->uuid,
            'status' => $round->status,
            'commitment' => $round->commitment,
            'player_cards' => $round->player_cards,
            'dealer_cards' => $resolved ? $round->dealer_cards : null,
            'revealed_deck' => $resolved ? $round->deck : null,
            'nonce' => $resolved ? $round->nonce : null,
            'decision' => $round->decision,
            'winner' => $round->winner,
            'outcome' => $round->outcome,
            'player_category' => $round->player_category,
            'dealer_category' => $round->dealer_category,
            'player_strength' => $round->player_strength,
            'dealer_strength' => $round->dealer_strength,
            'matched' => $round->matched,
            'score_awarded' => (int) $round->score_awarded,
            'state_version' => (int) $round->state_version,
            'resolved_at' => $round->resolved_at,
        ];
    }
}
