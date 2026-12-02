<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ai_providers')) {
            Schema::create('ai_providers', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->string('type', 20); // transcribe | text
                $table->string('driver', 50); // whisper_local | openai | gemini | claude
                $table->string('model', 100)->nullable();
                $table->text('api_key')->nullable(); // encrypted cast
                $table->unsignedInteger('priority')->default(100);
                $table->boolean('enabled')->default(true);
                $table->unsignedInteger('daily_call_limit')->default(0); // 0 = unlimited
                $table->string('cost_note', 200)->nullable();
                $table->timestamps();
                $table->index(['type', 'enabled', 'priority']);
            });
        }

        if (!Schema::hasTable('ai_usage')) {
            Schema::create('ai_usage', function (Blueprint $table) {
                $table->id();
                $table->foreignId('provider_id')->constrained('ai_providers')->cascadeOnDelete();
                $table->date('date');
                $table->unsignedInteger('calls')->default(0);
                $table->unsignedInteger('errors')->default(0);
                $table->timestamps();
                $table->unique(['provider_id', 'date']);
            });
        }

        if (!Schema::hasTable('caption_jobs')) {
            Schema::create('caption_jobs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('post_id')->nullable()->constrained('posts')->nullOnDelete();
                $table->string('video_path', 500)->nullable();
                $table->string('language', 20)->default('en');
                $table->string('status', 20)->default('queued'); // queued|processing|done|failed
                $table->string('stage', 30)->nullable(); // extracting|transcribing|cleaning
                $table->string('provider_used', 100)->nullable();
                $table->text('error')->nullable();
                $table->unsignedInteger('duration_seconds')->nullable();
                $table->boolean('consent')->default(false);
                $table->timestamps();
                $table->index(['user_id', 'status']);
            });
        }

        if (!Schema::hasTable('caption_segments')) {
            Schema::create('caption_segments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('job_id')->constrained('caption_jobs')->cascadeOnDelete();
                $table->unsignedInteger('idx');
                $table->unsignedInteger('start_ms');
                $table->unsignedInteger('end_ms');
                $table->text('text');
                $table->boolean('edited')->default(false);
                $table->timestamps();
                $table->index(['job_id', 'idx']);
            });
        }

        if (!Schema::hasTable('caption_styles')) {
            Schema::create('caption_styles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
                $table->string('name', 100);
                $table->json('settings');
                $table->timestamps();
                $table->index(['user_id']);
            });
        }

        if (!Schema::hasTable('thumbnail_candidates')) {
            Schema::create('thumbnail_candidates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('job_id')->constrained('caption_jobs')->cascadeOnDelete();
                $table->string('path', 500);
                $table->float('score')->default(0);
                $table->unsignedInteger('time_ms')->default(0);
                $table->timestamps();
                $table->index(['job_id', 'score']);
            });
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'ai_consent_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('ai_consent_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Non-destructive: keep media tables.
    }
};
