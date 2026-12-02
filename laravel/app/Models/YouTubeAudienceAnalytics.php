<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YouTubeAudienceAnalytics extends Model
{
    protected $table = 'youtube_audience_analytics';

    protected $fillable = [
        'user_id',
        'channel_id',
        'video_id',
        'date',
        'dimension_type',
        'dimension_value',
        'views',
        'average_view_duration_seconds',
        'average_view_percentage',
        'subscribers_gained',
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

    public function video()
    {
        return $this->belongsTo(YouTubeVideo::class, 'video_id', 'video_id');
    }
}