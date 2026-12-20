<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_poker_rounds', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('player_id', 128);
            $table->string('status', 20)->index();
            $table->json('initial_cards');
            $table->json('final_cards')->nullable();
            $table->json('held_positions')->nullable();
            $table->longText('deck');
            $table->char('deck_commitment', 64);
            $table->unsignedTinyInteger('draw_index')->default(5);
            $table->string('hand_category', 30)->nullable();
            $table->unsignedInteger('score_awarded')->default(0);
            $table->unsignedInteger('state_version')->default(1);
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();
            $table->index(['player_id', 'status']);
            $table->index(['player_id', 'created_at']);
        });

        Schema::create('video_poker_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('round_id')->constrained('video_poker_rounds')->cascadeOnDelete();
            $table->string('player_id', 128);
            $table->string('action', 20);
            $table->string('idempotency_key', 100);
            $table->unsignedInteger('state_version');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['round_id', 'player_id', 'idempotency_key'], 'video_poker_action_idempotency_unique');
        });

        Schema::create('video_poker_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('round_id')->constrained('video_poker_rounds')->cascadeOnDelete();
            $table->string('event_type', 60)->index();
            $table->string('actor_id', 128)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['round_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_poker_events');
        Schema::dropIfExists('video_poker_actions');
        Schema::dropIfExists('video_poker_rounds');
    }
};
