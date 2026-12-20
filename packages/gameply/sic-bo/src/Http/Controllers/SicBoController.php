<?php

declare(strict_types=1);

namespace Gameply\SicBo\Http\Controllers;

use Gameply\SicBo\Domain\SicBoProbability;
use Gameply\SicBo\Models\SicBoRound;
use Gameply\SicBo\Services\SicBoRoundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class SicBoController
{
    public function index(): View
    {
        return view('sic-bo::game');
    }

    public function probabilities(): JsonResponse
    {
        $distribution = SicBoProbability::sumDistribution();

        return response()->json([
            'total_outcomes' => SicBoProbability::totalOutcomes(),
            'sum_distribution' => $distribution,
            'counts' => [
                'big' => SicBoProbability::countFor('big'),
                'small' => SicBoProbability::countFor('small'),
                'any_triple' => SicBoProbability::countFor('any_triple'),
                'specific_triple' => SicBoProbability::countFor('specific_triple', 1),
                'specific_pair' => SicBoProbability::countFor('specific_pair', 1),
            ],
        ]);
    }

    public function current(Request $request): JsonResponse
    {
        $playerId = (string) $request->user()->getAuthIdentifier();
        $round = SicBoRound::query()
            ->where('player_id', $playerId)
            ->latest('id')
            ->first();

        return response()->json([
            'data' => $round === null ? null : $this->present($round),
            'history' => SicBoRound::query()
                ->where('player_id', $playerId)
                ->where('status', 'resolved')
                ->latest('id')
                ->limit(10)
                ->get(['uuid', 'prediction_type', 'prediction_value', 'dice_sum', 'matched', 'score_awarded', 'resolved_at']),
        ]);
    }

    public function store(Request $request, SicBoRoundService $service): JsonResponse
    {
        $round = $service->createRound((string) $request->user()->getAuthIdentifier());

        return response()->json(['data' => $this->present($round)], 201);
    }

    public function show(Request $request, SicBoRound $round): JsonResponse
    {
        abort_unless((string) $round->player_id === (string) $request->user()->getAuthIdentifier(), 404);

        return response()->json(['data' => $this->present($round)]);
    }

    public function predict(Request $request, SicBoRound $round, SicBoRoundService $service): JsonResponse
    {
        $validated = $request->validate([
            'prediction_type' => ['required', 'string', 'in:big,small,exact_total,any_triple,specific_triple,specific_pair'],
            'prediction_value' => ['nullable', 'integer', 'min:1', 'max:17'],
            'idempotency_key' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'state_version' => ['required', 'integer', 'min:1'],
        ]);

        $updated = $service->predict(
            $round,
            (string) $request->user()->getAuthIdentifier(),
            $validated['prediction_type'],
            isset($validated['prediction_value']) ? (int) $validated['prediction_value'] : null,
            $validated['idempotency_key'],
            (int) $validated['state_version'],
        );

        return response()->json(['data' => $this->present($updated)]);
    }

    private function present(SicBoRound $round): array
    {
        $resolved = $round->status === 'resolved';

        return [
            'id' => $round->getKey(),
            'uuid' => $round->uuid,
            'status' => $round->status,
            'commitment' => $round->commitment,
            'dice' => $resolved ? $round->dice : null,
            'nonce' => $resolved ? $round->nonce : null,
            'dice_sum' => $round->dice_sum,
            'prediction_type' => $round->prediction_type,
            'prediction_value' => $round->prediction_value,
            'matched' => $round->matched,
            'score_awarded' => (int) $round->score_awarded,
            'state_version' => (int) $round->state_version,
            'resolved_at' => $round->resolved_at,
        ];
    }
}
