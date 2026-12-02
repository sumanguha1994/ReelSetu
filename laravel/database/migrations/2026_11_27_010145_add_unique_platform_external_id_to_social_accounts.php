<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('social_accounts', function (Blueprint $table) {
            // Unique index on (provider, provider_id) so one social account
            // can only link to one ReelSetu user
            $table->unique(['provider', 'provider_id'], 'social_accounts_platform_external_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('social_accounts', function (Blueprint $table) {
            $table->dropUnique('social_accounts_platform_external_id_unique');
        });
    }
};