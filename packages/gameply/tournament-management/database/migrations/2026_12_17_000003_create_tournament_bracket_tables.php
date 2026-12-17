<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $prefix = (string) config('tournament-management.table_prefix', 'gameply_');

        Schema::create($prefix.'tournament_rounds', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->foreignId('tournament_id')->constrained($prefix.'tournaments')->cascadeOnDelete();
            $table->unsignedSmallInteger('round_number');
            $table->string('title', 120);
            $table->string('status', 24)->default('pending')->index();
            $table->timestamps();
            $table->unique(['tournament_id', 'round_number'], 'tournament_round_number_unique');
        });

        Schema::create($prefix.'tournament_matches', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->foreignId('tournament_id')->constrained($prefix.'tournaments')->cascadeOnDelete();
            $table->foreignId('round_id')->constrained($prefix.'tournament_rounds')->cascadeOnDelete();
            $table->unsignedInteger('match_number');
            $table->foreignId('participant_one_id')->nullable()->constrained($prefix.'tournament_participants')->nullOnDelete();
            $table->foreignId('participant_two_id')->nullable()->constrained($prefix.'tournament_participants')->nullOnDelete();
            $table->foreignId('winner_participant_id')->nullable()->constrained($prefix.'tournament_participants')->nullOnDelete();
            $table->unsignedInteger('participant_one_score')->nullable();
            $table->unsignedInteger('participant_two_score')->nullable();
            $table->string('status', 24)->default('pending')->index();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['round_id', 'match_number'], 'tournament_match_number_unique');
            $table->index(['tournament_id', 'status']);
        });
    }

    public function down(): void
    {
        $prefix = (string) config('tournament-management.table_prefix', 'gameply_');
        Schema::dropIfExists($prefix.'tournament_matches');
        Schema::dropIfExists($prefix.'tournament_rounds');
    }
};
