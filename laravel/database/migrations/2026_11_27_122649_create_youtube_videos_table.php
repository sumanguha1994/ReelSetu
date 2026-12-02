<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('youtube_videos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('channel_id')->constrained('youtube_channels')->cascadeOnDelete();
            $table->string('video_id', 50)->unique(); // YouTube video ID
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('thumbnail_url', 500)->nullable();
            $table->string('privacy_status', 20)->default('private'); // public, private, unlisted, scheduled
            $table->timestamp('published_at')->nullable();
            $table->string('duration', 20)->nullable(); // ISO 8601 PT1H2M3S
            $table->string('duration_seconds', 20)->nullable(); // seconds as integer
            $table->string('category_id', 20)->nullable();
            $table->json('tags')->nullable();
            $table->string('default_language', 10)->nullable();
            $table->string('default_audio_language', 10)->nullable();
            $table->boolean('embeddable')->default(true);
            $table->boolean('license')->nullable(); // youtube, creativeCommon
            $table->boolean('made_for_kids')->default(false);
            $table->boolean('self_declared_made_for_kids')->default(false);
            $table->json('content_details')->nullable(); // dimension, definition, caption, etc.
            $table->json('status')->nullable(); // privacyStatus, embeddable, license, etc.
            $table->json('statistics_snapshot')->nullable(); // viewCount, likeCount, commentCount at sync time
            $table->boolean('is_short')->default(false);
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->index(['channel_id', 'published_at']);
            $table->index(['channel_id', 'is_short']);
            $table->index(['user_id', 'video_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('youtube_videos');
    }
};