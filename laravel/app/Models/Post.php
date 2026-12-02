<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Post extends Model
{
    protected $fillable = [
        'user_id',
        'video_path',
        'video_filename',
        'video_size',
        'caption',
        'hashtags',
        'language',
        'subtitle_style',
        'platforms',
        'platform_results',
        'status',
        'scheduled_at',
        'published_at',
        'error_message',
    ];

    protected $casts = [
        'hashtags' => 'array',
        'platforms' => 'array',
        'platform_results' => 'array',
        'scheduled_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function platformResults(): HasMany
    {
        return $this->hasMany(PlatformResult::class);
    }

    public function isScheduled(): bool
    {
        return $this->status === 'scheduled' && $this->scheduled_at && $this->scheduled_at->isFuture();
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function getPlatformStatus(string $platform): ?string
    {
        return $this->platform_results[$platform]['status'] ?? null;
    }

    public function getPlatformPostId(string $platform): ?string
    {
        return $this->platform_results[$platform]['post_id'] ?? null;
    }
}