<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $prefix = (string) config('tournament-management.table_prefix', 'gameply_');

        Schema::create($prefix.'tournament_participants', function (Blueprint $table) use ($prefix): void {
            $table->id();
            $table->foreignId('tournament_id')->constrained($prefix.'tournaments')->cascadeOnDelete();
            $table->string('participant_ref', 120);
            $table->string('display_name', 120);
            $table->string('status', 24)->default('registered');
            $table->json('metadata')->nullable();
            $table->timestamp('registered_at');
            $table->timestamps();
            $table->unique(['tournament_id', 'participant_ref'], 'tournament_participant_ref_unique');
            $table->index(['tournament_id', 'status']);
        });
    }

    public function down(): void
    {
        $prefix = (string) config('tournament-management.table_prefix', 'gameply_');
        Schema::dropIfExists($prefix.'tournament_participants');
    }
};
