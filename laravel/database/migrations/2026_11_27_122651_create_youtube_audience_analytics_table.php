<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('youtube_audience_analytics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('channel_id')->constrained('youtube_channels')->cascadeOnDelete();
            $table->foreignId('video_id')->nullable()->constrained('youtube_videos', 'video_id')->cascadeOnDelete();
            $table->date('date');
            $table->string('dimension_type', 50); // country, age_group, gender, device_type, os, subscribed_status
            $table->string('dimension_value', 100); // US, 18-24, male, mobile, android, subscribed, etc.
            $table->unsignedBigInteger('views')->default(0);
            $table->unsignedBigInteger('average_view_duration_seconds')->default(0);
            $table->unsignedBigInteger('average_view_percentage')->default(0);
            $table->unsignedBigInteger('subscribers_gained')->default(0);
            $table->timestamps();

            $table->index(['channel_id', 'date', 'dimension_type'], 'yt_audience_channel_date_type_idx');
            $table->index(['video_id', 'date', 'dimension_type'], 'yt_audience_video_date_type_idx');
            $table->index(['user_id', 'date', 'dimension_type'], 'yt_audience_user_date_type_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('youtube_audience_analytics');
    }
};