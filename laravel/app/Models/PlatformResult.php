<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformResult extends Model
{
    protected $fillable = [
        'post_id',
        'platform',
        'platform_post_id',
        'status',
        'error_message',
        'metadata',
        'response_json',
        'error_json',
        'published_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'response_json' => 'array',
        'error_json' => 'array',
        'published_at' => 'datetime',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }
}