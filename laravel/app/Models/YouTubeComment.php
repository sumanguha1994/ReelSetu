<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class YouTubeComment extends Model
{
    use HasFactory;

    protected $table = 'youtube_comments';

    protected $fillable = [
        'user_id',
        'channel_id',
        'video_id',
        'comment_id',
        'parent_id',
        'author_name',
        'author_channel_id',
        'author_avatar_url',
        'text_display',
        'text_original',
        'like_count',
        'reply_count',
        'can_reply',
        'is_public',
        'published_at',
        'updated_at_youtube',
        'moderation_status',
        'is_own',
        'reply_to_name',
        'synced_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'updated_at_youtube' => 'datetime',
        'synced_at' => 'datetime',
        'is_own' => 'boolean',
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

    public function replies()
    {
        return $this->hasMany(self::class, 'parent_id', 'comment_id');
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id', 'comment_id');
    }
}