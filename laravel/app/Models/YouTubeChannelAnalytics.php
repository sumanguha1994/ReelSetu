<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YouTubeChannelAnalytics extends Model
{
    protected $table = 'youtube_channel_analytics';

    protected $fillable = [
        'user_id',
        'channel_id',
        'date',
        'views',
        'estimated_minutes_watched',
        'average_view_duration_seconds',
        'average_view_percentage',
        'likes',
        'comments',
        'shares',
        'subscribers_gained',
        'subscribers_lost',
        'estimated_revenue_cents',
        'estimated_ad_revenue_cents',
        'estimated_red_partner_revenue_cents',
        'monetized_playbacks',
        'ad_impressions',
        'cpm_cents',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function channel()
    {
        return $this->belongsTo(YouTubeChannel::class, 'channel_id');
    }
}