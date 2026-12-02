<?php

namespace Database\Factories;

use App\Models\YouTubeChannel;
use App\Models\YouTubeComment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class YouTubeCommentFactory extends Factory
{
    protected $model = YouTubeComment::class;

    public function definition(): array
    {
        return [
            'user_id' => fn(array $attrs) => YouTubeChannel::find($attrs['channel_id'])?->user_id,
            'channel_id' => YouTubeChannel::factory(),
            'video_id' => Str::random(11),
            'comment_id' => 'c_' . Str::random(10),
            'parent_id' => null,
            'author_name' => $this->faker->name(),
            'author_channel_id' => null,
            'author_avatar_url' => null,
            'text_display' => $this->faker->sentence(),
            'text_original' => $this->faker->sentence(),
            'like_count' => 0,
            'reply_count' => 0,
            'can_reply' => true,
            'is_public' => true,
            'is_own' => false,
            'published_at' => now()->subHour(),
            'moderation_status' => 'published',
            'synced_at' => now(),
        ];
    }
}
