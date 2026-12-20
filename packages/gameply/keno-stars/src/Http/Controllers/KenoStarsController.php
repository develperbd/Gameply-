<?php

declare(strict_types=1);

namespace Gameply\KenoStars\Http\Controllers;

use Gameply\KenoStars\Domain\KenoProbability;
use Gameply\KenoStars\Models\KenoStarsRound;
use Gameply\KenoStars\Services\KenoRoundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class KenoStarsController
{
    public function index(): View
    {
        return view('keno-stars::game');
    }

    public function probabilities(): JsonResponse
    {
        $distribution = KenoProbability::distribution();
        $counts = array_map(static fn (int $count): string => (string) $count, $distribution);
        $percentages = array_map(
            static fn (int $count): float => round(KenoProbability::percentage($count), 6),
            $distribution,
        );

        return response()->json([
            'total_outcomes' => (string) KenoProbability::totalOutcomes(),
            'match_counts' => $counts,
            'match_percentages' => $percentages,
        ]);
    }

    public function current(Request $request): JsonResponse
    {
        $playerId = (string) $request->user()->getAuthIdentifier();
        $round = KenoStarsRound::query()
            ->where('player_id', $playerId)
            ->latest('id')
            ->first();

        return response()->json([
            'data' => $round === null ? null : $this->present($round),
            'history' => KenoStarsRound::query()
                ->where('player_id', $playerId)
                ->where('status', 'resolved')
                ->latest('id')
                ->limit(10)
                ->get(['uuid', 'match_count', 'score_awarded', 'resolved_at']),
        ]);
    }

    public function store(Request $request, KenoRoundService $service): JsonResponse
    {
        $round = $service->createRound((string) $request->user()->getAuthIdentifier());

        return response()->json(['data' => $this->present($round)], 201);
    }

    public function show(Request $request, KenoStarsRound $round): JsonResponse
    {
        abort_unless((string) $round->player_id === (string) $request->user()->getAuthIdentifier(), 404);

        return response()->json(['data' => $this->present($round)]);
    }

    public function select(Request $request, KenoStarsRound $round, KenoRoundService $service): JsonResponse
    {
        $validated = $request->validate([
            'player_picks' => ['required', 'array', 'size:5'],
            'player_picks.*' => ['required', 'integer', 'between:1,80', 'distinct'],
            'idempotency_key' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'state_version' => ['required', 'integer', 'min:1'],
        ]);

        $updated = $service->submitSelection(
            $round,
            (string) $request->user()->getAuthIdentifier(),
            $validated['player_picks'],
            $validated['idempotency_key'],
            (int) $validated['state_version'],
        );

        return response()->json(['data' => $this->present($updated)]);
    }

    private function present(KenoStarsRound $round): array
    {
        $resolved = $round->status === 'resolved';

        return [
            'id' => $round->getKey(),
            'uuid' => $round->uuid,
            'status' => $round->status,
            'commitment' => $round->commitment,
            'draw' => $resolved ? $round->draw : null,
            'nonce' => $resolved ? $round->nonce : null,
            'player_picks' => $round->player_picks,
            'match_numbers' => $round->match_numbers,
            'match_count' => $round->match_count,
            'score_awarded' => (int) $round->score_awarded,
            'state_version' => (int) $round->state_version,
            'resolved_at' => $round->resolved_at,
        ];
    }
}
