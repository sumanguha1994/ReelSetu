<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class YouTubeVideo extends Model
{
    use HasFactory;

    protected $table = 'youtube_videos';

    protected $fillable = [
        'user_id',
        'channel_id',
        'video_id',
        'title',
        'description',
        'thumbnail_url',
        'privacy_status',
        'published_at',
        'duration',
        'duration_seconds',
        'category_id',
        'tags',
        'default_language',
        'default_audio_language',
        'embeddable',
        'license',
        'made_for_kids',
        'self_declared_made_for_kids',
        'content_details',
        'status',
        'statistics_snapshot',
        'is_short',
        'last_synced_at',
    ];

    protected $casts = [
        'tags' => 'array',
        'content_details' => 'array',
        'status' => 'array',
        'statistics_snapshot' => 'array',
        'published_at' => 'datetime',
        'last_synced_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function channel()
    {
        return $this->belongsTo(YouTubeChannel::class, 'channel_id');
    }

    public function videoAnalytics()
    {
        return $this->hasMany(YouTubeVideoAnalytics::class, 'video_id', 'video_id');
    }

    public function audienceAnalytics()
    {
        return $this->hasMany(YouTubeAudienceAnalytics::class, 'video_id', 'video_id');
    }

    public function trafficSources()
    {
        return $this->hasMany(YouTubeTrafficSource::class, 'video_id', 'video_id');
    }

    public function comments()
    {
        return $this->hasMany(YouTubeComment::class, 'video_id', 'video_id');
    }
}