<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('royal_roulette_rounds', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('status', 20)->index();
            $table->char('commitment', 64);
            $table->text('secret_seed');
            $table->unsignedTinyInteger('result');
            $table->timestamp('opens_at');
            $table->timestamp('closes_at')->index();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
        Schema::create('royal_roulette_predictions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('round_id')->constrained('royal_roulette_rounds')->cascadeOnDelete();
            $table->string('player_id', 128);
            $table->string('idempotency_key', 100);
            $table->json('selections');
            $table->json('outcomes')->nullable();
            $table->timestamps();
            $table->unique(['round_id', 'player_id'], 'rr_one_prediction_per_player_unique');
            $table->unique(['round_id', 'player_id', 'idempotency_key'], 'rr_prediction_idempotency_unique');
            $table->index(['round_id', 'player_id']);
        });

        Schema::create('royal_roulette_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('round_id')->constrained('royal_roulette_rounds')->cascadeOnDelete();
            $table->string('event_type', 60)->index();
            $table->string('actor_id', 128)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['round_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('royal_roulette_events');
        Schema::dropIfExists('royal_roulette_predictions');
        Schema::dropIfExists('royal_roulette_rounds');
    }
};
