<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThumbnailCandidate extends Model
{
    protected $table = 'thumbnail_candidates';

    protected $fillable = ['job_id', 'path', 'score', 'time_ms'];

    protected $casts = [
        'score' => 'float',
        'time_ms' => 'integer',
    ];

    public function job()
    {
        return $this->belongsTo(CaptionJob::class, 'job_id');
    }
}
