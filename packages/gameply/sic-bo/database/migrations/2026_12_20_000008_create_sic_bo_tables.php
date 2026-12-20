<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sic_bo_rounds', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('player_id', 128);
            $table->string('status', 20)->index();
            $table->longText('dice');
            $table->longText('nonce');
            $table->char('commitment', 64);
            $table->string('prediction_type', 30)->nullable();
            $table->unsignedTinyInteger('prediction_value')->nullable();
            $table->unsignedTinyInteger('dice_sum')->nullable();
            $table->boolean('matched')->nullable();
            $table->unsignedInteger('score_awarded')->default(0);
            $table->unsignedInteger('state_version')->default(1);
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['player_id', 'status']);
            $table->index(['player_id', 'created_at']);
        });

        Schema::create('sic_bo_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('round_id')->constrained('sic_bo_rounds')->cascadeOnDelete();
            $table->string('player_id', 128);
            $table->string('prediction_type', 30);
            $table->unsignedTinyInteger('prediction_value')->nullable();
            $table->string('idempotency_key', 100);
            $table->unsignedInteger('state_version');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['round_id', 'player_id', 'idempotency_key'], 'sic_bo_action_idempotency_unique');
        });

        Schema::create('sic_bo_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('round_id')->constrained('sic_bo_rounds')->cascadeOnDelete();
            $table->string('event_type', 60)->index();
            $table->string('actor_id', 128)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['round_id', 'created_at']);
        });

        Schema::create('sic_bo_player_locks', function (Blueprint $table): void {
            $table->string('player_id', 128)->primary();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sic_bo_player_locks');
        Schema::dropIfExists('sic_bo_events');
        Schema::dropIfExists('sic_bo_actions');
        Schema::dropIfExists('sic_bo_rounds');
    }
};
