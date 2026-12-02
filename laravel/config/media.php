<?php

return [
    'max_video_duration' => (int) env('MEDIA_MAX_VIDEO_DURATION', 180),
    'max_caption_generations_per_day' => (int) env('MEDIA_MAX_CAPTION_GENERATIONS', 10),
    'max_concurrent_heavy_jobs' => (int) env('MEDIA_MAX_CONCURRENT_JOBS', 1),
    'temp_ttl' => (int) env('MEDIA_TEMP_TTL', 3600),

    // Whisper: set the model path for ffmpeg's built-in "whisper" filter, or a CLI binary.
    'whisper_binary' => env('WHISPER_BINARY', ''),
    'whisper_model' => env('WHISPER_MODEL', ''),

    // Fonts (used by ASS/libass burn-in). Point to available font files.
    'fonts' => [
        'latin' => env('MEDIA_FONT_LATIN', 'C:/Windows/Fonts/arialbd.ttf'),
        'bengali' => env('MEDIA_FONT_BENGALI', 'C:/Windows/Fonts/Nirmala.ttc'),
        'hindi' => env('MEDIA_FONT_HINDI', 'C:/Windows/Fonts/Nirmala.ttc'),
    ],

    'thumbnail' => [
        'frames' => (int) env('MEDIA_THUMB_FRAMES', 12),
        'top' => (int) env('MEDIA_THUMB_TOP', 6),
        'width' => 1280,
        'height' => 720,
        'max_bytes' => 2 * 1024 * 1024,
    ],
];
