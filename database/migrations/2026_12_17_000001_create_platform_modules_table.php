<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_modules', function (Blueprint $table): void {
            $table->id();
            $table->string('module_id', 120)->unique();
            $table->string('name', 160);
            $table->string('version', 40);
            $table->string('module_type', 32);
            $table->string('status', 32)->default('discovered')->index();
            $table->string('provider_class')->nullable();
            $table->json('manifest')->nullable();
            $table->timestamp('installed_at')->nullable();
            $table->timestamp('enabled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_modules');
    }
};
