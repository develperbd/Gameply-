<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $prefix = (string) config('tournament-management.table_prefix', 'gameply_');

        Schema::create($prefix.'tournaments', function (Blueprint $table): void {
            $table->id();
            $table->string('public_id', 36)->unique();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->string('status', 32)->default('draft')->index();
            $table->unsignedInteger('max_participants')->nullable();
            $table->unsignedInteger('minimum_participants')->default(2);
            $table->timestamp('registration_opens_at')->nullable();
            $table->timestamp('registration_closes_at')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->json('settings')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        $prefix = (string) config('tournament-management.table_prefix', 'gameply_');
        Schema::dropIfExists($prefix.'tournaments');
    }
};
