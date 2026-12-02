<?php

namespace Database\Factories;

use App\Models\SocialAccount;
use App\Models\User;
use App\Models\YouTubeChannel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class YouTubeChannelFactory extends Factory
{
    protected $model = YouTubeChannel::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'social_account_id' => SocialAccount::factory(),
            'channel_id' => 'UC' . Str::upper(Str::random(20)),
            'title' => $this->faker->company(),
            'handle' => '@' . Str::lower(Str::random(8)),
            'description' => $this->faker->sentence(),
            'subscriber_count' => $this->faker->numberBetween(0, 100000),
            'view_count' => $this->faker->numberBetween(0, 1000000),
            'video_count' => $this->faker->numberBetween(0, 100),
            'subscriber_count_hidden' => false,
            'last_synced_at' => now(),
        ];
    }
}
