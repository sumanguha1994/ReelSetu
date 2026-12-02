<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['youtube_video_analytics', 'youtube_audience_analytics', 'youtube_traffic_sources'] as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            // Drop the FK on video_id if it exists, then change type to string (YouTube IDs are strings).
            try {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropForeign(['video_id']);
                });
            } catch (\Throwable $e) {
                // FK may not exist / already dropped
            }

            try {
                Schema::table($table, function (Blueprint $t) {
                    $t->string('video_id', 50)->nullable()->change();
                });
            } catch (\Throwable $e) {
                // ignore if already string
            }
        }
    }

    public function down(): void
    {
        // Non-destructive: leave as string (YouTube IDs are strings).
    }
};
