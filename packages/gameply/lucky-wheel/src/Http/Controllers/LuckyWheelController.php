<?php

declare(strict_types=1);

namespace Gameply\LuckyWheel\Http\Controllers;

use Gameply\LuckyWheel\Models\LuckyWheelSpin;
use Gameply\LuckyWheel\Services\LuckyWheelSpinService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class LuckyWheelController
{
    public function index(): View
    {
        return view('lucky-wheel::game');
    }

    public function current(Request $request): JsonResponse
    {
        $playerId = (string) $request->user()->getAuthIdentifier();
        $spin = LuckyWheelSpin::query()
            ->where('player_id', $playerId)
            ->latest('id')
            ->first();

        return response()->json([
            'data' => $spin === null ? null : $this->present($spin),
            'history' => LuckyWheelSpin::query()
                ->where('player_id', $playerId)
                ->where('status', 'resolved')
                ->latest('id')
                ->limit(10)
                ->get(['uuid', 'score_awarded', 'resolved_at']),
        ]);
    }

    public function store(Request $request, LuckyWheelSpinService $service): JsonResponse
    {
        $spin = $service->createSpin((string) $request->user()->getAuthIdentifier());

        return response()->json(['data' => $this->present($spin)], 201);
    }

    public function resolve(Request $request, LuckyWheelSpin $spin, LuckyWheelSpinService $service): JsonResponse
    {
        abort_unless((string) $spin->player_id === (string) $request->user()->getAuthIdentifier(), 404);

        $validated = $request->validate([
            'idempotency_key' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'state_version' => ['required', 'integer', 'min:1'],
        ]);

        $resolved = $service->resolve(
            $spin,
            (string) $request->user()->getAuthIdentifier(),
            $validated['idempotency_key'],
            (int) $validated['state_version'],
        );

        return response()->json(['data' => $this->present($resolved)]);
    }

    private function present(LuckyWheelSpin $spin): array
    {
        $resolved = $spin->status === 'resolved';

        return [
            'id' => $spin->getKey(),
            'uuid' => $spin->uuid,
            'status' => $spin->status,
            'segment_snapshot' => $spin->segment_snapshot,
            'config_hash' => $spin->config_hash,
            'commitment' => $spin->commitment,
            'winning_segment' => $resolved ? $spin->winning_segment : null,
            'nonce' => $resolved ? $spin->nonce : null,
            'score_awarded' => (int) $spin->score_awarded,
            'state_version' => (int) $spin->state_version,
            'resolved_at' => $spin->resolved_at,
        ];
    }
}
