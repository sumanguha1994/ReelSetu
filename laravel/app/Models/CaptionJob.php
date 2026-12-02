<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CaptionJob extends Model
{
    protected $table = 'caption_jobs';

    protected $fillable = [
        'user_id', 'post_id', 'video_path', 'language', 'status', 'stage',
        'provider_used', 'error', 'duration_seconds', 'consent',
    ];

    protected $casts = [
        'consent' => 'boolean',
        'duration_seconds' => 'integer',
    ];

    public function segments()
    {
        return $this->hasMany(CaptionSegment::class, 'job_id')->orderBy('idx');
    }

    public function candidates()
    {
        return $this->hasMany(ThumbnailCandidate::class, 'job_id')->orderByDesc('score');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
