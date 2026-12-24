<?php

declare(strict_types=1);

namespace Gameply\SolitaireClassic\Http\Controllers;

use Gameply\SolitaireClassic\Domain\SolitaireReplayVerifier;
use Gameply\SolitaireClassic\Models\SolitaireGame;
use Gameply\SolitaireClassic\Models\SolitaireMove;
use Gameply\SolitaireClassic\Services\SolitaireGameService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class SolitaireController
{
    public function index(): View
    {
        return view('solitaire-classic::game');
    }

    public function current(Request $request): JsonResponse
    {
        $playerId = (string) $request->user()->getAuthIdentifier();
        $game = SolitaireGame::query()
            ->where('player_id', $playerId)
            ->where('status', 'active')
            ->latest('id')
            ->first();

        $history = SolitaireGame::query()
            ->where('player_id', $playerId)
            ->whereIn('status', ['won', 'abandoned'])
            ->latest('id')
            ->limit(10)
            ->get(['id', 'uuid', 'status', 'draw_mode', 'moves_count', 'elapsed_seconds', 'state_version', 'resolved_at']);

        return response()->json([
            'data' => $game === null ? null : $this->present($game),
            'history' => $history,
            'statistics' => $this->statisticsFor($playerId),
        ]);
    }

    public function store(Request $request, SolitaireGameService $service): JsonResponse
    {
        $validated = $request->validate([
            'draw_mode' => ['required', 'in:draw-one,draw-three'],
        ]);

        $game = $service->createGame((string) $request->user()->getAuthIdentifier(), $validated['draw_mode']);

        return response()->json(['data' => $this->present($game)], 201);
    }

    public function show(Request $request, SolitaireGame $game): JsonResponse
    {
        abort_unless(Gate::allows('view', $game), 404);

        return response()->json(['data' => $this->present($game)]);
    }

    public function action(Request $request, SolitaireGame $game, SolitaireGameService $service): JsonResponse
    {
        abort_unless((string) $game->player_id === (string) $request->user()->getAuthIdentifier(), 404);

        $validated = $request->validate([
            'action' => ['required', 'in:draw,move'],
            'source' => ['required_if:action,move', 'nullable', 'string', 'max:32', 'regex:/^(tableau:[0-6]|waste:0|foundation:(clubs|diamonds|hearts|spades))$/'],
            'destination' => ['required_if:action,move', 'nullable', 'string', 'max:32', 'regex:/^(tableau:[0-6]|foundation:(clubs|diamonds|hearts|spades))$/'],
            'card_id' => ['required_if:action,move', 'nullable', 'string', 'max:20', 'regex:/^(clubs|diamonds|hearts|spades)-(A|[2-9]|10|J|Q|K)$/'],
            'idempotency_key' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'state_version' => ['required', 'integer', 'min:1'],
        ]);

        $updated = $service->act(
            $game,
            (string) $request->user()->getAuthIdentifier(),
            $validated['action'],
            array_intersect_key($validated, array_flip(['source', 'destination', 'card_id'])),
            $validated['idempotency_key'],
            (int) $validated['state_version'],
        );

        return response()->json(['data' => $this->present($updated)]);
    }

    public function undo(Request $request, SolitaireGame $game, SolitaireGameService $service): JsonResponse
    {
        abort_unless((string) $game->player_id === (string) $request->user()->getAuthIdentifier(), 404);

        $validated = $request->validate([
            'idempotency_key' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'state_version' => ['required', 'integer', 'min:1'],
        ]);

        $updated = $service->undo(
            $game,
            (string) $request->user()->getAuthIdentifier(),
            $validated['idempotency_key'],
            (int) $validated['state_version'],
        );

        return response()->json(['data' => $this->present($updated)]);
    }

    public function restart(Request $request, SolitaireGame $game, SolitaireGameService $service): JsonResponse
    {
        abort_unless((string) $game->player_id === (string) $request->user()->getAuthIdentifier(), 404);

        $validated = $request->validate([
            'state_version' => ['required', 'integer', 'min:1'],
        ]);

        $restarted = $service->restart(
            $game,
            (string) $request->user()->getAuthIdentifier(),
            (int) $validated['state_version'],
        );

        return response()->json(['data' => $this->present($restarted)], 201);
    }

    public function abandon(Request $request, SolitaireGame $game, SolitaireGameService $service): JsonResponse
    {
        abort_unless((string) $game->player_id === (string) $request->user()->getAuthIdentifier(), 404);

        $validated = $request->validate([
            'state_version' => ['required', 'integer', 'min:1'],
        ]);

        $updated = $service->abandon(
            $game,
            (string) $request->user()->getAuthIdentifier(),
            (int) $validated['state_version'],
        );

        return response()->json(['data' => $this->present($updated)]);
    }

    public function hint(Request $request, SolitaireGame $game, SolitaireGameService $service): JsonResponse
    {
        abort_unless((string) $game->player_id === (string) $request->user()->getAuthIdentifier(), 404);

        return response()->json(['hint' => $service->hint($game, (string) $request->user()->getAuthIdentifier())]);
    }

    public function statistics(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->statisticsFor((string) $request->user()->getAuthIdentifier())]);
    }

    public function replay(Request $request, SolitaireGame $game): JsonResponse
    {
        abort_unless((string) $game->player_id === (string) $request->user()->getAuthIdentifier(), 404);
        abort_if($game->status === 'active', 404);

        $moves = SolitaireMove::query()
            ->where('game_id', $game->getKey())
            ->orderBy('id')
            ->get();

        $verification = SolitaireReplayVerifier::verify(
            $game->uuid,
            $game->nonce,
            $game->deck,
            $game->initial_state,
            $moves->all(),
            $game->state,
            $game->commitment,
            (bool) $game->allow_foundation_return,
        );

        return response()->json([
            'data' => [
                'uuid' => $game->uuid,
                'status' => $game->status,
                'draw_mode' => $game->draw_mode,
                'deck' => $game->deck,
                'nonce' => $game->nonce,
                'commitment' => $game->commitment,
                'moves' => $moves->map(static fn (SolitaireMove $move): array => [
                    'sequence' => $move->sequence,
                    'action_type' => $move->action_type,
                    'source' => $move->source,
                    'destination' => $move->destination,
                    'card_ids' => $move->card_ids,
                    'created_at' => $move->created_at,
                ])->all(),
            ],
            'verification' => $verification,
        ]);
    }

    private function statisticsFor(string $playerId): array
    {
        return DB::table('solitaire_classic_statistics')
            ->where('player_id', $playerId)
            ->orderBy('draw_mode')
            ->get(['draw_mode', 'games_started', 'games_won', 'games_abandoned', 'total_moves', 'total_seconds', 'best_seconds'])
            ->map(static fn ($row): array => (array) $row)
            ->all();
    }

    private function present(SolitaireGame $game): array
    {
        $state = $game->state;
        $resolved = $game->status !== 'active';

        return [
            'id' => $game->getKey(),
            'uuid' => $game->uuid,
            'status' => $game->status,
            'draw_mode' => $game->draw_mode,
            'allow_foundation_return' => (bool) $game->allow_foundation_return,
            'state' => [
                'draw_mode' => $state['draw_mode'],
                'stock_count' => count($state['stock']),
                'waste' => $state['waste'],
                'tableau' => array_map(
                    static fn (array $pile): array => array_map(
                        static fn (array $card): array => $card['face_up'] ? $card : ['face_up' => false],
                        $pile,
                    ),
                    $state['tableau'],
                ),
                'foundations' => $state['foundations'],
                'moves' => $state['moves'],
                'status' => $state['status'],
            ],
            'commitment' => $game->commitment,
            'revealed_deck' => $resolved ? $game->deck : null,
            'nonce' => $resolved ? $game->nonce : null,
            'state_version' => (int) $game->state_version,
            'moves_count' => (int) $game->moves_count,
            'elapsed_seconds' => (int) $game->elapsed_seconds,
            'started_at' => $game->started_at,
            'resolved_at' => $game->resolved_at,
        ];
    }
}
