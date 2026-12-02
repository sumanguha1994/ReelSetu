<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('video_path');
            $table->string('video_filename');
            $table->unsignedBigInteger('video_size');
            $table->string('caption')->nullable();
            $table->json('hashtags')->nullable();
            $table->string('language')->default('English');
            $table->string('subtitle_style')->default('Modern');
            $table->json('platforms'); // ['facebook', 'instagram', 'youtube']
            $table->json('platform_results')->nullable(); // Per-platform publishing results
            $table->enum('status', ['draft', 'pending', 'publishing', 'published', 'failed', 'scheduled'])->default('draft');
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};