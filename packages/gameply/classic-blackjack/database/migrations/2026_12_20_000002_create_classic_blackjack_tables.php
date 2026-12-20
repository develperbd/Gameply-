<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blackjack_hands', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('player_id', 128);
            $table->string('status', 20)->index();
            $table->json('player_cards');
            $table->json('dealer_cards');
            $table->longText('deck');
            $table->char('deck_commitment', 64);
            $table->unsignedSmallInteger('deck_index')->default(4);
            $table->unsignedInteger('state_version')->default(1);
            $table->unsignedTinyInteger('score_multiplier')->default(1);
            $table->string('result', 20)->nullable();
            $table->unsignedInteger('score_awarded')->default(0);
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();
            $table->index(['player_id', 'status']);
            $table->index(['player_id', 'created_at']);
        });

        Schema::create('blackjack_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('hand_id')->constrained('blackjack_hands')->cascadeOnDelete();
            $table->string('player_id', 128);
            $table->string('action', 20);
            $table->string('idempotency_key', 100);
            $table->unsignedInteger('state_version');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['hand_id', 'player_id', 'idempotency_key'], 'blackjack_action_idempotency_unique');
            $table->index(['hand_id', 'created_at']);
        });

        Schema::create('blackjack_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('hand_id')->constrained('blackjack_hands')->cascadeOnDelete();
            $table->string('event_type', 60)->index();
            $table->string('actor_id', 128)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['hand_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blackjack_events');
        Schema::dropIfExists('blackjack_actions');
        Schema::dropIfExists('blackjack_hands');
    }
};
