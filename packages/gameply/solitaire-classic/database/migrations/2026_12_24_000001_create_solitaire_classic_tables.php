<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solitaire_classic_player_locks', function (Blueprint $table): void {
            $table->string('player_id', 128)->primary();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('solitaire_classic_games', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('player_id', 128)->index();
            $table->string('status', 16)->index();
            $table->string('draw_mode', 12);
            $table->boolean('allow_foundation_return')->default(false);
            $table->longText('deck');
            $table->longText('state');
            $table->longText('initial_state');
            $table->char('commitment', 64);
            $table->longText('nonce');
            $table->unsignedInteger('state_version')->default(1);
            $table->unsignedInteger('snapshot_sequence')->default(1);
            $table->unsignedInteger('moves_count')->default(0);
            $table->unsignedInteger('elapsed_seconds')->default(0);
            $table->timestamp('started_at');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['player_id', 'status']);
            $table->index(['player_id', 'created_at']);
        });

        Schema::create('solitaire_classic_moves', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('game_id')->constrained('solitaire_classic_games')->cascadeOnDelete();
            $table->unsignedInteger('sequence');
            $table->string('action_type', 16);
            $table->string('source', 32)->nullable();
            $table->string('destination', 32)->nullable();
            $table->json('card_ids')->nullable();
            $table->string('idempotency_key', 100);
            $table->unsignedInteger('state_version');
            $table->char('before_hash', 64);
            $table->char('after_hash', 64);
            $table->longText('before_state');
            $table->longText('after_state');
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['game_id', 'sequence'], 'solitaire_classic_move_sequence_unique');
            $table->unique(['game_id', 'idempotency_key'], 'solitaire_classic_move_idempotency_unique');
        });

        Schema::create('solitaire_classic_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('game_id')->constrained('solitaire_classic_games')->cascadeOnDelete();
            $table->unsignedInteger('sequence');
            $table->longText('state');
            $table->unsignedInteger('moves_count');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['game_id', 'sequence'], 'solitaire_classic_snapshot_sequence_unique');
        });

        Schema::create('solitaire_classic_statistics', function (Blueprint $table): void {
            $table->id();
            $table->string('player_id', 128);
            $table->string('draw_mode', 12);
            $table->unsignedInteger('games_started')->default(0);
            $table->unsignedInteger('games_won')->default(0);
            $table->unsignedInteger('games_abandoned')->default(0);
            $table->unsignedBigInteger('total_moves')->default(0);
            $table->unsignedBigInteger('total_seconds')->default(0);
            $table->unsignedInteger('best_seconds')->nullable();
            $table->timestamps();
            $table->unique(['player_id', 'draw_mode'], 'solitaire_classic_statistics_player_mode_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solitaire_classic_statistics');
        Schema::dropIfExists('solitaire_classic_snapshots');
        Schema::dropIfExists('solitaire_classic_moves');
        Schema::dropIfExists('solitaire_classic_games');
        Schema::dropIfExists('solitaire_classic_player_locks');
    }
};
