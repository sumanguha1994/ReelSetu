<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class YouTubeSyncLog extends Model
{
    use HasFactory;

    protected $table = 'youtube_sync_logs';

    protected $fillable = [
        'user_id',
        'channel_id',
        'sync_type',
        'status',
        'quota_units_used',
        'items_processed',
        'items_failed',
        'error_message',
        'metadata',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function channel()
    {
        return $this->belongsTo(YouTubeChannel::class);
    }
}