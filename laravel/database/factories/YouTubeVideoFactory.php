<?php

namespace Database\Factories;

use App\Models\YouTubeChannel;
use App\Models\YouTubeVideo;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class YouTubeVideoFactory extends Factory
{
    protected $model = YouTubeVideo::class;

    public function definition(): array
    {
        return [
            'user_id' => fn(array $attrs) => YouTubeChannel::find($attrs['channel_id'])?->user_id,
            'channel_id' => YouTubeChannel::factory(),
            'video_id' => Str::random(11),
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->sentence(),
            'thumbnail_url' => 'https://example.com/' . Str::random(6) . '.jpg',
            'privacy_status' => 'public',
            'published_at' => now()->subDays(2),
            'duration' => 'PT30S',
            'duration_seconds' => 30,
            'category_id' => '22',
            'tags' => [],
            'statistics_snapshot' => ['view_count' => 10, 'like_count' => 2, 'comment_count' => 1],
            'is_short' => false,
            'last_synced_at' => now(),
        ];
    }
}
