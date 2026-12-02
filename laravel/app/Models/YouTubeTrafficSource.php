<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YouTubeTrafficSource extends Model
{
    protected $table = 'youtube_traffic_sources';

    protected $fillable = [
        'user_id',
        'channel_id',
        'video_id',
        'date',
        'traffic_source_type',
        'traffic_source_detail',
        'views',
        'estimated_minutes_watched',
        'average_view_duration_seconds',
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