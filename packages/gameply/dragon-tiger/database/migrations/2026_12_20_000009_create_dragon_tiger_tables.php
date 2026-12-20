<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dragon_tiger_rounds', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('player_id', 128);
            $table->string('status', 20)->index();
            $table->longText('dragon_card');
            $table->longText('tiger_card');
            $table->longText('deck');
            $table->longText('nonce');
            $table->char('commitment', 64);
            $table->string('prediction', 10)->nullable();
            $table->string('winner', 10)->nullable();
            $table->unsignedTinyInteger('dragon_rank')->nullable();
            $table->unsignedTinyInteger('tiger_rank')->nullable();
            $table->boolean('matched')->nullable();
            $table->unsignedInteger('score_awarded')->default(0);
            $table->unsignedInteger('state_version')->default(1);
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['player_id', 'status']);
            $table->index(['player_id', 'created_at']);
        });

        Schema::create('dragon_tiger_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('round_id')->constrained('dragon_tiger_rounds')->cascadeOnDelete();
            $table->string('player_id', 128);
            $table->string('prediction', 10);
            $table->string('idempotency_key', 100);
            $table->unsignedInteger('state_version');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['round_id', 'player_id', 'idempotency_key'], 'dragon_tiger_action_idempotency_unique');
        });

        Schema::create('dragon_tiger_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('round_id')->constrained('dragon_tiger_rounds')->cascadeOnDelete();
            $table->string('event_type', 60)->index();
            $table->string('actor_id', 128)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['round_id', 'created_at']);
        });

        Schema::create('dragon_tiger_player_locks', function (Blueprint $table): void {
            $table->string('player_id', 128)->primary();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dragon_tiger_player_locks');
        Schema::dropIfExists('dragon_tiger_events');
        Schema::dropIfExists('dragon_tiger_actions');
        Schema::dropIfExists('dragon_tiger_rounds');
    }
};
