<?php

return [
    'currency' => '₹',

    'plans' => [
        'day' => ['label' => 'Day', 'price' => 15, 'videos' => 3],
        'monthly' => ['label' => 'Monthly', 'price' => 99, 'videos' => 30],
        'yearly' => ['label' => 'Yearly', 'price' => 999, 'videos' => 30, 'per' => 'month'],
    ],

    // Community access stage table (by registered user count).
    'stages' => [
        ['name' => 'Beta', 'min' => 1, 'max' => 9, 'access' => 'free_forever'],
        ['name' => 'Early', 'min' => 10, 'max' => 49, 'access' => 'one_month'],
        ['name' => 'Stable', 'min' => 50, 'max' => 99, 'access' => '13_days'],
        ['name' => 'Scalable', 'min' => 100, 'max' => null, 'access' => '5_days'],
    ],

    // Limits explanation (read from config, not hardcoded in views).
    'limits_list' => [
        'Lifetime channel views and per-range views are separate metrics.',
        'Daily upload limit is enforced per user (separate from API quota).',
        'Videos allowed per period depends on your plan.',
        'Analytics may lag behind live YouTube counts by a few hours.',
    ],

    'trial_video_cap' => (int) env('TRIAL_VIDEO_CAP', 3),

    // Community access: free for now (toggle via config).
    'community' => [
        'free' => (bool) env('COMMUNITY_FREE', true),
    ],

    'live_note' => 'YouTube and WhatsApp Status are live. Facebook and Instagram are coming soon.',
    'payments_enabled' => false,
];
