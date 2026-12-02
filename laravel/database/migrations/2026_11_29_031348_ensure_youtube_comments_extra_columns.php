<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('youtube_comments')) {
            return;
        }

        Schema::table('youtube_comments', function (Blueprint $table) {
            if (!Schema::hasColumn('youtube_comments', 'is_own')) {
                $table->boolean('is_own')->default(false);
            }
            if (!Schema::hasColumn('youtube_comments', 'reply_to_name')) {
                $table->string('reply_to_name', 200)->nullable();
            }
            if (!Schema::hasColumn('youtube_comments', 'synced_at')) {
                $table->timestamp('synced_at')->nullable();
            }
            if (!Schema::hasColumn('youtube_comments', 'updated_at_youtube')) {
                $table->timestamp('updated_at_youtube')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Non-destructive.
    }
};
