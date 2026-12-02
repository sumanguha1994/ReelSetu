<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\YouTubeChannel;
use App\Models\YouTubeSyncLog;
use Illuminate\Database\Eloquent\Factories\Factory;

class YouTubeSyncLogFactory extends Factory
{
    protected $model = YouTubeSyncLog::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'channel_id' => YouTubeChannel::factory(),
            'sync_type' => 'full',
            'status' => 'completed',
            'quota_units_used' => 0,
            'items_processed' => 0,
            'items_failed' => 0,
            'started_at' => now(),
            'completed_at' => now(),
        ];
    }
}
