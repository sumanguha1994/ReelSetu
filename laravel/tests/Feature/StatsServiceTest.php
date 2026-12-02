<?php

namespace Tests\Feature;

use App\Models\SocialAccount;
use App\Models\User;
use App\Models\YouTubeChannel;
use App\Models\YouTubeComment;
use App\Models\YouTubeVideo;
use App\Services\StatsService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class StatsServiceTest extends TestCase
{
    use DatabaseMigrations;

    public function test_counts_are_consistent_and_comments_include_replies(): void
    {
        $user = User::factory()->create();
        $account = SocialAccount::factory()->create(['user_id' => $user->id]);
        $channel = YouTubeChannel::factory()->create([
            'user_id' => $user->id,
            'social_account_id' => $account->id,
            'view_count' => 1000,
        ]);

        YouTubeVideo::factory()->count(2)->create(['channel_id' => $channel->id, 'user_id' => $user->id]);

        $c1 = YouTubeComment::factory()->create(['channel_id' => $channel->id, 'user_id' => $user->id, 'comment_id' => 't1', 'parent_id' => null]);
        YouTubeComment::factory()->create(['channel_id' => $channel->id, 'user_id' => $user->id, 'comment_id' => 't2', 'parent_id' => null]);
        YouTubeComment::factory()->create(['channel_id' => $channel->id, 'user_id' => $user->id, 'comment_id' => 'r1', 'parent_id' => 't1']);

        $stats = app(StatsService::class);

        $this->assertSame(3, $stats->commentCount((string) $channel->id), 'comments = threads + replies');
        $this->assertSame(2, $stats->videoCount((string) $channel->id), 'videos = list length');
        $this->assertSame(1000, $stats->lifetimeViews($channel)['value']);
        $this->assertSame('Lifetime', $stats->lifetimeViews($channel)['label']);
    }

    public function test_number_formatter(): void
    {
        $stats = app(StatsService::class);
        $this->assertSame('999', $stats->format(999));
        $this->assertSame('1.2K', $stats->format(1200));
        $this->assertSame('3.4M', $stats->format(3400000));
    }
}
