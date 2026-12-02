<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('youtube_comments', function (Blueprint $table) {
            // Drop foreign key constraint first
            $table->dropForeign(['video_id']);
            // Change column type from unsignedBigInteger to string
            $table->string('video_id', 50)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Non-destructive: keep video_id as string (YouTube IDs are strings).
    }
};