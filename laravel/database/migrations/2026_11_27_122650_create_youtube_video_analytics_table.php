<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('youtube_video_analytics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('channel_id')->constrained('youtube_channels')->cascadeOnDelete();
            $table->foreignId('video_id')->constrained('youtube_videos', 'video_id')->cascadeOnDelete();
            $table->date('date'); // YYYY-MM-DD
            $table->unsignedBigInteger('views')->default(0);
            $table->unsignedBigInteger('estimated_minutes_watched')->default(0);
            $table->unsignedBigInteger('average_view_duration_seconds')->default(0);
            $table->unsignedBigInteger('average_view_percentage')->default(0); // 0-100
            $table->unsignedBigInteger('likes')->default(0);
            $table->unsignedBigInteger('comments')->default(0);
            $table->unsignedBigInteger('shares')->default(0);
            $table->unsignedBigInteger('subscribers_gained')->default(0);
            $table->unsignedBigInteger('subscribers_lost')->default(0);
            $table->unsignedBigInteger('estimated_revenue_cents')->nullable(); // requires monetary scope
            $table->unsignedBigInteger('estimated_ad_revenue_cents')->nullable();
            $table->unsignedBigInteger('estimated_red_partner_revenue_cents')->nullable();
            $table->unsignedBigInteger('monetized_playbacks')->nullable();
            $table->unsignedBigInteger('ad_impressions')->nullable();
            $table->unsignedBigInteger('cpm_cents')->nullable();
            $table->unsignedBigInteger('estimated_minutes_watched_red')->nullable();
            $table->unsignedBigInteger('average_view_duration_red_seconds')->nullable();
            $table->timestamps();

            $table->unique(['video_id', 'date'], 'youtube_video_analytics_unique');
            $table->index(['channel_id', 'date']);
            $table->index(['user_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('youtube_video_analytics');
    }
};