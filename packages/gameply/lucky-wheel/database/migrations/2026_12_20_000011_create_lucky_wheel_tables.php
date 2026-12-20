<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lucky_wheel_segments', function (Blueprint $table): void {
            $table->id();
            $table->string('segment_key', 40)->unique();
            $table->string('label', 60);
            $table->unsignedInteger('weight');
            $table->unsignedSmallInteger('practice_score')->default(0);
            $table->char('color', 7);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });

        DB::table('lucky_wheel_segments')->insert([
            ['segment_key' => 'gold-star', 'label' => 'Gold Star', 'weight' => 15, 'practice_score' => 15, 'color' => '#D9A441', 'sort_order' => 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['segment_key' => 'blue-comet', 'label' => 'Blue Comet', 'weight' => 15, 'practice_score' => 15, 'color' => '#3978B8', 'sort_order' => 2, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['segment_key' => 'ruby-moon', 'label' => 'Ruby Moon', 'weight' => 15, 'practice_score' => 15, 'color' => '#A83B55', 'sort_order' => 3, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['segment_key' => 'emerald', 'label' => 'Emerald', 'weight' => 15, 'practice_score' => 15, 'color' => '#23836A', 'sort_order' => 4, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['segment_key' => 'double-stars', 'label' => 'Double Stars', 'weight' => 10, 'practice_score' => 30, 'color' => '#7655A8', 'sort_order' => 5, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['segment_key' => 'silver-cloud', 'label' => 'Silver Cloud', 'weight' => 10, 'practice_score' => 10, 'color' => '#64788D', 'sort_order' => 6, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['segment_key' => 'lucky-seven', 'label' => 'Lucky Seven', 'weight' => 10, 'practice_score' => 50, 'color' => '#B87A32', 'sort_order' => 7, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['segment_key' => 'cosmic-wave', 'label' => 'Cosmic Wave', 'weight' => 10, 'practice_score' => 20, 'color' => '#316C88', 'sort_order' => 8, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::create('lucky_wheel_spins', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('player_id', 128);
            $table->string('status', 20)->index();
            $table->longText('segment_snapshot');
            $table->longText('winning_segment');
            $table->longText('nonce');
            $table->char('config_hash', 64);
            $table->char('commitment', 64);
            $table->unsignedInteger('score_awarded')->default(0);
            $table->unsignedInteger('state_version')->default(1);
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['player_id', 'status']);
            $table->index(['player_id', 'created_at']);
        });

        Schema::create('lucky_wheel_actions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('spin_id')->constrained('lucky_wheel_spins')->cascadeOnDelete();
            $table->string('player_id', 128);
            $table->string('idempotency_key', 100);
            $table->unsignedInteger('state_version');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['spin_id', 'player_id', 'idempotency_key'], 'lucky_wheel_action_idempotency_unique');
        });

        Schema::create('lucky_wheel_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('spin_id')->constrained('lucky_wheel_spins')->cascadeOnDelete();
            $table->string('event_type', 60)->index();
            $table->string('actor_id', 128)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['spin_id', 'created_at']);
        });

        Schema::create('lucky_wheel_player_locks', function (Blueprint $table): void {
            $table->string('player_id', 128)->primary();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lucky_wheel_player_locks');
        Schema::dropIfExists('lucky_wheel_events');
        Schema::dropIfExists('lucky_wheel_actions');
        Schema::dropIfExists('lucky_wheel_spins');
        Schema::dropIfExists('lucky_wheel_segments');
    }
};
