<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rummy_arena_rounds', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('player_id', 128);
            $table->string('status', 24)->index();
            $table->longText('player_hand');
            $table->longText('opponent_hand');
            $table->longText('deck');
            $table->longText('stock');
            $table->longText('discard_pile');
            $table->json('wild_indicator');
            $table->string('initial_discard_id', 80);
            $table->string('wild_rank', 3);
            $table->longText('nonce');
            $table->longText('bot_seed');
            $table->char('commitment', 64);
            $table->string('draw_source', 12)->nullable();
            $table->string('drawn_card_id', 80)->nullable();
            $table->unsignedSmallInteger('turn_count')->default(0);
            $table->unsignedInteger('state_version')->default(1);
            $table->string('winner', 12)->nullable();
            $table->unsignedInteger('score_awarded')->default(0);
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['player_id', 'status']);
            $table->index(['player_id', 'created_at']);
        });

        Schema::create('rummy_arena_moves', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('round_id')->constrained('rummy_arena_rounds')->cascadeOnDelete();
            $table->string('actor_id', 128);
            $table->string('move_type', 16);
            $table->string('card_id', 80)->nullable();
            $table->string('source', 12)->nullable();
            $table->string('idempotency_key', 100);
            $table->char('payload_hash', 64);
            $table->unsignedInteger('state_version');
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['round_id', 'actor_id', 'idempotency_key'], 'rummy_arena_move_idempotency_unique');
            $table->index(['round_id', 'created_at']);
        });

        Schema::create('rummy_arena_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('round_id')->constrained('rummy_arena_rounds')->cascadeOnDelete();
            $table->string('event_type', 60)->index();
            $table->string('actor_id', 128)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['round_id', 'created_at']);
        });

        Schema::create('rummy_arena_player_locks', function (Blueprint $table): void {
            $table->string('player_id', 128)->primary();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rummy_arena_player_locks');
        Schema::dropIfExists('rummy_arena_events');
        Schema::dropIfExists('rummy_arena_moves');
        Schema::dropIfExists('rummy_arena_rounds');
    }
};
