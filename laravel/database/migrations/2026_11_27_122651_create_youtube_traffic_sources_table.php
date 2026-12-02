<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('youtube_traffic_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('channel_id')->constrained('youtube_channels')->cascadeOnDelete();
            $table->foreignId('video_id')->nullable()->constrained('youtube_videos', 'video_id')->cascadeOnDelete();
            $table->date('date');
            $table->string('traffic_source_type', 50); // insightTrafficSourceType values
            $table->string('traffic_source_detail', 200)->nullable(); // insightTrafficSourceDetail (search terms, external URLs)
            $table->unsignedBigInteger('views')->default(0);
            $table->unsignedBigInteger('estimated_minutes_watched')->default(0);
            $table->unsignedBigInteger('average_view_duration_seconds')->default(0);
            $table->timestamps();

            $table->index(['channel_id', 'date', 'traffic_source_type'], 'yt_traffic_channel_date_type_idx');
            $table->index(['video_id', 'date', 'traffic_source_type'], 'yt_traffic_video_date_type_idx');
            $table->index(['user_id', 'date'], 'yt_traffic_user_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('youtube_traffic_sources');
    }
};