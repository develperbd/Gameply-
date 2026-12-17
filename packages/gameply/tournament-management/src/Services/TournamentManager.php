<?php

namespace Gameply\TournamentManagement\Services;

use Gameply\TournamentManagement\Models\Tournament;
use Gameply\TournamentManagement\Models\TournamentParticipant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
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

    private function lockedTournament(int $id): Tournament
    {
        return Tournament::query()->lockForUpdate()->findOrFail($id);
    }
}
