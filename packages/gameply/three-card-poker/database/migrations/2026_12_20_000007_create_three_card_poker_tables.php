<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('three_card_poker_rounds', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('player_id', 128);
            $table->string('status', 20)->index();
            $table->json('player_cards');
            $table->json('dealer_up_card');
            $table->longText('dealer_cards');
            $table->longText('deck');
            $table->char('deck_commitment', 64);
            $table->string('decision', 10)->nullable();
            $table->boolean('dealer_qualifies')->nullable();
            $table->string('player_category', 30)->nullable();
            $table->string('dealer_category', 30)->nullable();
            $table->string('outcome', 40)->nullable();
            $table->unsignedInteger('score_awarded')->default(0);
            $table->unsignedInteger('state_version')->default(1);
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['player_id', 'status']);
            $table->index(['player_id', 'created_at']);
        });

        Schema::create('three_card_poker_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('round_id')->constrained('three_card_poker_rounds')->cascadeOnDelete();
            $table->string('player_id', 128);
            $table->string('decision', 10);
            $table->string('idempotency_key', 100);
            $table->unsignedInteger('state_version');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['round_id', 'player_id', 'idempotency_key'], 'three_card_poker_action_idempotency_unique');
        });

        Schema::create('three_card_poker_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('round_id')->constrained('three_card_poker_rounds')->cascadeOnDelete();
            $table->string('event_type', 60)->index();
            $table->string('actor_id', 128)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['round_id', 'created_at']);
        });

        Schema::create('three_card_poker_player_locks', function (Blueprint $table): void {
            $table->string('player_id', 128)->primary();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('three_card_poker_player_locks');
        Schema::dropIfExists('three_card_poker_events');
        Schema::dropIfExists('three_card_poker_actions');
        Schema::dropIfExists('three_card_poker_rounds');
    }
};
