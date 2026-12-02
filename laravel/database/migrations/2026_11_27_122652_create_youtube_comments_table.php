<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('youtube_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('channel_id')->constrained('youtube_channels')->cascadeOnDelete();
            $table->foreignId('video_id')->nullable()->constrained('youtube_videos', 'video_id')->cascadeOnDelete();
            $table->string('comment_id', 100)->unique(); // YouTube comment thread ID
            $table->string('parent_id', 100)->nullable(); // For replies
            $table->string('author_name', 200);
            $table->string('author_channel_id', 100)->nullable();
            $table->string('author_avatar_url', 500)->nullable();
            $table->text('text_display')->nullable(); // HTML
            $table->text('text_original')->nullable(); // Plain text
            $table->unsignedBigInteger('like_count')->default(0);
            $table->unsignedBigInteger('reply_count')->default(0);
            $table->boolean('can_reply')->default(true);
            $table->boolean('is_public')->default(true);
            $table->timestamp('published_at');
            $table->string('moderation_status', 50)->nullable(); // heldForReview, published, rejected
            $table->timestamps();

            $table->index(['channel_id', 'published_at']);
            $table->index(['video_id', 'published_at']);
            $table->index(['user_id', 'published_at']);
            $table->index(['parent_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('youtube_comments');
    }
};