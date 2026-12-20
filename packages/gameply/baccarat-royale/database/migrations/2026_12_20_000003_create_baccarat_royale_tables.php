<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('baccarat_rounds', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('player_id', 128);
            $table->string('status', 20)->index();
            $table->string('prediction', 12)->nullable();
            $table->json('player_cards');
            $table->json('banker_cards');
            $table->longText('shoe');
            $table->char('shoe_commitment', 64);
            $table->unsignedSmallInteger('draw_index')->default(0);
            $table->unsignedTinyInteger('player_total')->nullable();
            $table->unsignedTinyInteger('banker_total')->nullable();
            $table->string('outcome', 12)->nullable();
            $table->unsignedInteger('score_awarded')->default(0);
            $table->unsignedInteger('state_version')->default(1);
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();
            $table->index(['player_id', 'status']);
            $table->index(['player_id', 'created_at']);
        });

        Schema::create('baccarat_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('round_id')->constrained('baccarat_rounds')->cascadeOnDelete();
            $table->string('player_id', 128);
            $table->string('action', 20);
            $table->string('idempotency_key', 100);
            $table->unsignedInteger('state_version');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['round_id', 'player_id', 'idempotency_key'], 'baccarat_action_idempotency_unique');
            $table->index(['round_id', 'created_at']);
        });

        Schema::create('baccarat_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('round_id')->constrained('baccarat_rounds')->cascadeOnDelete();
            $table->string('event_type', 60)->index();
            $table->string('actor_id', 128)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['round_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('baccarat_events');
        Schema::dropIfExists('baccarat_actions');
        Schema::dropIfExists('baccarat_rounds');
    }
};
