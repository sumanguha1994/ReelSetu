<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class YouTubeChannel extends Model
{
    use HasFactory;

    protected $table = 'youtube_channels';

    protected $fillable = [
        'user_id',
        'social_account_id',
        'channel_id',
        'title',
        'handle',
        'description',
        'custom_url',
        'country',
        'published_at',
        'thumbnail_url',
        'banner_url',
        'subscriber_count',
        'view_count',
        'video_count',
        'subscriber_count_hidden',
        'branding_settings',
        'content_owner_details',
        'status',
        'last_synced_at',
    ];

    protected $casts = [
        'branding_settings' => 'array',
        'content_owner_details' => 'array',
        'status' => 'array',
        'published_at' => 'datetime',
        'last_synced_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function socialAccount()
    {
        return $this->belongsTo(SocialAccount::class);
    }

    public function videos()
    {
        return $this->hasMany(YouTubeVideo::class, 'channel_id');
    }

    public function channelAnalytics()
    {
        return $this->hasMany(YouTubeChannelAnalytics::class, 'channel_id');
    }

    public function audienceAnalytics()
    {
        return $this->hasMany(YouTubeAudienceAnalytics::class, 'channel_id');
    }

    public function trafficSources()
    {
        return $this->hasMany(YouTubeTrafficSource::class, 'channel_id');
    }

    public function comments()
    {
        return $this->hasMany(YouTubeComment::class, 'channel_id');
    }

    public function syncLogs()
    {
        return $this->hasMany(YouTubeSyncLog::class, 'channel_id');
    }
}