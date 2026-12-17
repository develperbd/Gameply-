<?php

namespace Gameply\TournamentManagement\Services;

use Gameply\TournamentManagement\Models\Tournament;
use Gameply\TournamentManagement\Models\TournamentMatch;
use Gameply\TournamentManagement\Models\TournamentParticipant;
use Gameply\TournamentManagement\Models\TournamentRound;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class TournamentManager
{
    /**
     * @throws ValidationException
     */
    public function create(array $attributes): Tournament
    {
        $data = Validator::make($attributes, [
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:10000'],
            'max_participants' => ['nullable', 'integer', 'min:2', 'max:100000'],
            'minimum_participants' => ['nullable', 'integer', 'min:2', 'max:100000'],
            'registration_opens_at' => ['nullable', 'date'],
            'registration_closes_at' => ['nullable', 'date', 'after_or_equal:registration_opens_at'],
            'starts_at' => ['nullable', 'date', 'after_or_equal:registration_closes_at'],
            'settings' => ['nullable', 'array'],
        ])->validate();

        if (isset($data['max_participants'], $data['minimum_participants']) && $data['minimum_participants'] > $data['max_participants']) {
            throw ValidationException::withMessages([
                'minimum_participants' => 'Minimum participants cannot exceed the maximum capacity.',
            ]);
        }

        return Tournament::query()->create([
            ...$data,
            'public_id' => (string) Str::uuid(),
            'status' => 'draft',
            'minimum_participants' => $data['minimum_participants'] ?? (int) config('tournament-management.minimum_participants', 2),
            'settings' => $data['settings'] ?? [],
        ]);
    }

    public function openRegistration(int $tournamentId): Tournament
    {
        return DB::transaction(function () use ($tournamentId): Tournament {
            $tournament = $this->lockedTournament($tournamentId);

            if ($tournament->status !== 'draft') {
                throw new RuntimeException('Registration can only be opened for a draft tournament.');
            }

            if ($tournament->registration_opens_at !== null && $tournament->registration_opens_at->isFuture()) {
                throw new RuntimeException('The scheduled registration opening time has not arrived.');
            }

            if ($tournament->registration_closes_at !== null && $tournament->registration_closes_at->isPast()) {
                throw new RuntimeException('The registration closing time has already passed.');
            }

            $tournament->forceFill([
                'status' => 'registration_open',
                'registration_opens_at' => $tournament->registration_opens_at ?? now(),
            ])->save();

            return $tournament->refresh();
        });
    }

    public function registerParticipant(
        int $tournamentId,
        string $participantRef,
        string $displayName,
        array $metadata = [],
    ): TournamentParticipant {
        return DB::transaction(function () use ($tournamentId, $participantRef, $displayName, $metadata): TournamentParticipant {
            $tournament = $this->lockedTournament($tournamentId);

            if ($tournament->status !== 'registration_open') {
                throw new RuntimeException('This tournament is not accepting registrations.');
            }

            if ($tournament->registration_closes_at !== null && $tournament->registration_closes_at->isPast()) {
                throw new RuntimeException('Tournament registration has closed.');
            }

            $existing = $tournament->participants()
                ->where('participant_ref', $participantRef)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $participantCount = $tournament->participants()->where('status', 'registered')->count();

            if ($tournament->max_participants !== null && $participantCount >= $tournament->max_participants) {
                throw new RuntimeException('Tournament participant capacity has been reached.');
            }

            $data = Validator::make([
                'participant_ref' => $participantRef,
                'display_name' => $displayName,
                'metadata' => $metadata,
            ], [
                'participant_ref' => ['required', 'string', 'max:120'],
                'display_name' => ['required', 'string', 'max:120'],
                'metadata' => ['array'],
            ])->validate();

            return $tournament->participants()->create([
                ...$data,
                'status' => 'registered',
                'registered_at' => now(),
            ]);
        });
    }

    public function start(int $tournamentId): Tournament
    {
        return DB::transaction(function () use ($tournamentId): Tournament {
            $tournament = $this->lockedTournament($tournamentId);
            $count = $tournament->participants()->where('status', 'registered')->count();

            if ($tournament->status !== 'registration_open') {
                throw new RuntimeException('Only a tournament with open registration can start.');
            }

            if ($count < $tournament->minimum_participants) {
                throw new RuntimeException('The minimum participant count has not been reached.');
            }

            if ($tournament->starts_at !== null && $tournament->starts_at->isFuture()) {
                throw new RuntimeException('The scheduled tournament start time has not arrived.');
            }

            $tournament->forceFill([
                'status' => 'in_progress',
                'started_at' => now(),
            ])->save();

            return $tournament->refresh();
        });
    }

    public function complete(int $tournamentId): Tournament
    {
        return DB::transaction(function () use ($tournamentId): Tournament {
            $tournament = $this->lockedTournament($tournamentId);

            if ($tournament->status !== 'in_progress') {
                throw new RuntimeException('Only an in-progress tournament can be completed.');
            }

            if ($tournament->matches()->where('status', 'pending')->exists()) {
                throw new RuntimeException('All tournament matches must be resolved before completion.');
            }

            $tournament->forceFill([
                'status' => 'completed',
                'completed_at' => now(),
            ])->save();

            return $tournament->refresh();
        });
    }

    public function cancel(int $tournamentId): Tournament
    {
        return DB::transaction(function () use ($tournamentId): Tournament {
            $tournament = $this->lockedTournament($tournamentId);

            if (in_array($tournament->status, ['completed', 'cancelled'], true)) {
                throw new RuntimeException('A completed or cancelled tournament cannot be cancelled again.');
            }

            $tournament->forceFill(['status' => 'cancelled'])->save();

            return $tournament->refresh();
        });
    }

    public function generateSingleEliminationBracket(int $tournamentId): array
    {
        return DB::transaction(function () use ($tournamentId): array {
            $tournament = $this->lockedTournament($tournamentId);

            if ($tournament->status !== 'in_progress') {
                throw new RuntimeException('A bracket can only be generated for an in-progress tournament.');
            }

            if ($tournament->rounds()->exists()) {
                throw new RuntimeException('A bracket has already been generated for this tournament.');
            }

            $participants = $tournament->participants()
                ->where('status', 'registered')
                ->orderBy('id')
                ->get();

            if ($participants->count() < $tournament->minimum_participants) {
                throw new RuntimeException('The minimum participant count has not been reached.');
            }

            $slotCount = 2 ** (int) ceil(log($participants->count(), 2));
            $roundCount = (int) log($slotCount, 2);
            $rounds = [];

            for ($roundNumber = 1; $roundNumber <= $roundCount; $roundNumber++) {
                $rounds[] = $tournament->rounds()->create([
                    'round_number' => $roundNumber,
                    'title' => $roundNumber === $roundCount ? 'Final' : 'Round '.$roundNumber,
                    'status' => 'pending',
                ]);
            }

            $firstRound = $rounds[0];
            $matchCount = (int) ($slotCount / 2);

            for ($matchNumber = 1; $matchNumber <= $matchCount; $matchNumber++) {
                $participantOne = $participants->get(($matchNumber - 1) * 2);
                $participantTwo = $participants->get((($matchNumber - 1) * 2) + 1);
                $occupied = (int) ($participantOne !== null) + (int) ($participantTwo !== null);

                $firstRound->matches()->create([
                    'tournament_id' => $tournament->id,
                    'match_number' => $matchNumber,
                    'participant_one_id' => $participantOne?->id,
                    'participant_two_id' => $participantTwo?->id,
                    'winner_participant_id' => $occupied === 1 ? ($participantOne?->id ?? $participantTwo?->id) : null,
                    'status' => $occupied === 0 ? 'bye' : ($occupied === 1 ? 'completed' : 'pending'),
                    'completed_at' => $occupied === 1 ? now() : null,
                ]);
            }

            for ($roundIndex = 1; $roundIndex < count($rounds); $roundIndex++) {
                $roundMatchCount = (int) ($slotCount / (2 ** ($roundIndex + 1)));

                for ($matchNumber = 1; $matchNumber <= $roundMatchCount; $matchNumber++) {
                    $rounds[$roundIndex]->matches()->create([
                        'tournament_id' => $tournament->id,
                        'match_number' => $matchNumber,
                        'status' => 'pending',
                    ]);
                }
            }

            $this->advanceAutomaticByes($rounds);

            return $tournament->rounds()->with('matches')->orderBy('round_number')->get()->all();
        });
    }

    public function recordMatchResult(
        int $matchId,
        int $participantOneScore,
        int $participantTwoScore,
        int $winnerParticipantId,
    ): TournamentMatch {
        return DB::transaction(function () use ($matchId, $participantOneScore, $participantTwoScore, $winnerParticipantId): TournamentMatch {
            $match = TournamentMatch::query()->findOrFail($matchId);
            $tournament = $this->lockedTournament($match->tournament_id);

            if ($tournament->status !== 'in_progress') {
                throw new RuntimeException('Match results can only be recorded while the tournament is in progress.');
            }

            $match = TournamentMatch::query()->lockForUpdate()->findOrFail($matchId);

            if ($match->status !== 'pending' || $match->participant_one_id === null || $match->participant_two_id === null) {
                throw new RuntimeException('Only a pending match with two participants can receive a result.');
            }

            if ($participantOneScore < 0 || $participantTwoScore < 0 || $participantOneScore === $participantTwoScore) {
                throw new RuntimeException('Match scores must be non-negative and cannot be tied.');
            }

            $expectedWinner = $participantOneScore > $participantTwoScore
                ? $match->participant_one_id
                : $match->participant_two_id;

            if ($winnerParticipantId !== $expectedWinner) {
                throw new RuntimeException('The declared winner does not match the submitted scores.');
            }

            $match->forceFill([
                'participant_one_score' => $participantOneScore,
                'participant_two_score' => $participantTwoScore,
                'winner_participant_id' => $winnerParticipantId,
                'status' => 'completed',
                'completed_at' => now(),
            ])->save();

            $this->advanceAutomaticByesForRound($match->round);

            return $match->refresh();
        });
    }

    private function advanceAutomaticByes(array $rounds): void
    {
        for ($index = 1; $index < count($rounds); $index++) {
            $previousRound = $rounds[$index - 1];
            $nextRound = $rounds[$index];

            $feeders = $previousRound->matches()->orderBy('match_number')->get();

            foreach ($nextRound->matches()->orderBy('match_number')->get() as $nextMatch) {
                if ($nextMatch->status === 'completed' && $nextMatch->participant_one_score !== null) {
                    continue;
                }

                $left = $feeders->get(($nextMatch->match_number - 1) * 2);
                $right = $feeders->get((($nextMatch->match_number - 1) * 2) + 1);
                $one = $left?->winner_participant_id;
                $two = $right?->winner_participant_id;
                $occupied = (int) ($one !== null) + (int) ($two !== null);
                $feedersResolved = in_array($left?->status, ['completed', 'bye'], true)
                    && in_array($right?->status, ['completed', 'bye'], true);
                $isBye = $feedersResolved && $occupied === 1;
                $isEmpty = $feedersResolved && $occupied === 0;

                $nextMatch->forceFill([
                    'participant_one_id' => $one,
                    'participant_two_id' => $two,
                    'winner_participant_id' => $isBye ? ($one ?? $two) : null,
                    'status' => $isEmpty ? 'bye' : ($isBye ? 'completed' : 'pending'),
                    'completed_at' => $isBye ? now() : null,
                ])->save();
            }
        }
    }

    private function advanceAutomaticByesForRound(TournamentRound $round): void
    {
        $round->refresh();

        if ($round->matches()->whereNotIn('status', ['completed', 'bye'])->exists()) {
            return;
        }

        $nextRound = $round->tournament->rounds()
            ->where('round_number', $round->round_number + 1)
            ->first();

        if ($nextRound !== null) {
            $rounds = $round->tournament->rounds()
                ->with('matches')
                ->orderBy('round_number')
                ->get()
                ->all();

            $this->advanceAutomaticByes($rounds);
        }
    }

    private function lockedTournament(int $id): Tournament
    {
        return Tournament::query()->lockForUpdate()->findOrFail($id);
    }
}
