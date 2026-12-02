<?php

return [
    // Request the monetary analytics scope on connect (off by default).
    'request_monetary_scope' => env('YOUTUBE_REQUEST_MONETARY_SCOPE', false),

    // Daily API quota budget (units) per user, resets at midnight Pacific.
    'daily_quota_budget' => (int) env('YOUTUBE_DAILY_QUOTA_BUDGET', 8000),

    // Manual sync / refresh cooldown in seconds.
    'sync_cooldown_seconds' => (int) env('YOUTUBE_SYNC_COOLDOWN', 300),

    // ReelSetu per-user daily upload cap (separate from API quota; videos.insert bucket).
    'daily_upload_limit' => (int) env('YOUTUBE_DAILY_UPLOAD_LIMIT', 5),

    // Consider cached analytics fresh for this many seconds (default 6h).
    'cache_fresh_seconds' => (int) env('YOUTUBE_CACHE_FRESH', 21600),
];
