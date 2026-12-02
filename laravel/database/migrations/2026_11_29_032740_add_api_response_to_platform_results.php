<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('platform_results')) {
            return;
        }

        Schema::table('platform_results', function (Blueprint $table) {
            if (!Schema::hasColumn('platform_results', 'response_json')) {
                $table->json('response_json')->nullable();
            }
            if (!Schema::hasColumn('platform_results', 'error_json')) {
                $table->json('error_json')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Non-destructive.
    }
};
