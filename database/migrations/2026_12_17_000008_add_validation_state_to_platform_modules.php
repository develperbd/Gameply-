<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_modules', function (Blueprint $table): void {
            $table->timestamp('validated_at')->nullable()->after('version');
            $table->json('validation_report')->nullable()->after('manifest');
        });
    }

    public function down(): void
    {
        Schema::table('platform_modules', function (Blueprint $table): void {
            $table->dropColumn(['validated_at', 'validation_report']);
        });
    }
};
