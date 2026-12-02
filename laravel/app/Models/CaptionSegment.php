<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CaptionSegment extends Model
{
    protected $table = 'caption_segments';

    protected $fillable = ['job_id', 'idx', 'start_ms', 'end_ms', 'text', 'edited'];

    protected $casts = [
        'idx' => 'integer',
        'start_ms' => 'integer',
        'end_ms' => 'integer',
        'edited' => 'boolean',
    ];

    public function job()
    {
        return $this->belongsTo(CaptionJob::class, 'job_id');
    }
}
