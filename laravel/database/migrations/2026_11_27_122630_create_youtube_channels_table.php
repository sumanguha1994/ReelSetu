<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('youtube_channels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('social_account_id')->constrained()->cascadeOnDelete();
            $table->string('channel_id', 100)->unique(); // UC... 
            $table->string('title', 255);
            $table->string('handle', 100)->nullable(); // @handle
            $table->text('description')->nullable();
            $table->string('custom_url', 100)->nullable();
            $table->string('country', 10)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('thumbnail_url', 500)->nullable();
            $table->string('banner_url', 500)->nullable();
            $table->unsignedBigInteger('subscriber_count')->default(0);
            $table->unsignedBigInteger('view_count')->default(0);
            $table->unsignedBigInteger('video_count')->default(0);
            $table->boolean('subscriber_count_hidden')->default(false);
            $table->json('branding_settings')->nullable();
            $table->json('content_owner_details')->nullable();
            $table->json('status')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'channel_id']);
            $table->unique(['social_account_id', 'channel_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('youtube_channels');
    }
};