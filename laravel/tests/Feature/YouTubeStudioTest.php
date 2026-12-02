<?php

namespace Tests\Feature;

use App\Models\SocialAccount;
use App\Models\User;
use App\Models\YouTubeChannel;
use App\Models\YouTubeComment;
use App\Models\YouTubeSyncLog;
use App\Models\YouTubeVideo;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class YouTubeStudioTest extends TestCase
{
    use DatabaseMigrations;

    protected function makeUserWithChannel(): array
    {
        $user = User::factory()->create();
        $account = SocialAccount::factory()->create(['user_id' => $user->id]);
        $channel = YouTubeChannel::factory()->create([
            'user_id' => $user->id,
            'social_account_id' => $account->id,
        ]);

        return [$user, $account, $channel];
    }

    public function test_user_cannot_read_another_users_videos(): void
    {
        [$userA, $accountA, $channelA] = $this->makeUserWithChannel();
        $videoA = YouTubeVideo::factory()->create(['channel_id' => $channelA->id, 'user_id' => $userA->id, 'title' => 'A video']);

        [$userB, $accountB, $channelB] = $this->makeUserWithChannel();
        $videoB = YouTubeVideo::factory()->create(['channel_id' => $channelB->id, 'user_id' => $userB->id, 'title' => 'B video']);

        $res = $this->actingAs($userA)->getJson('/reelsetu/studio/videos');
        $res->assertOk();

        $ids = collect($res->json('videos'))->pluck('id')->all();
        $this->assertContains($videoA->video_id, $ids);
        $this->assertNotContains($videoB->video_id, $ids);
    }

    public function test_user_cannot_read_another_users_comments(): void
    {
        [$userA, , $channelA] = $this->makeUserWithChannel();
        YouTubeComment::factory()->create(['channel_id' => $channelA->id, 'user_id' => $userA->id, 'text_original' => 'A comment']);

        [$userB, , $channelB] = $this->makeUserWithChannel();
        YouTubeComment::factory()->create(['channel_id' => $channelB->id, 'user_id' => $userB->id, 'text_original' => 'B comment']);

        $res = $this->actingAs($userA)->getJson('/reelsetu/studio/comments');
        $res->assertOk();
        $texts = collect($res->json('comments'))->pluck('text_original')->all();
        $this->assertContains('A comment', $texts);
        $this->assertNotContains('B comment', $texts);
    }

    public function test_user_cannot_read_another_users_sync_logs(): void
    {
        [$userA, , $channelA] = $this->makeUserWithChannel();
        YouTubeSyncLog::factory()->create(['user_id' => $userA->id, 'channel_id' => $channelA->id, 'sync_type' => 'A-sync']);

        [$userB, , $channelB] = $this->makeUserWithChannel();
        YouTubeSyncLog::factory()->create(['user_id' => $userB->id, 'channel_id' => $channelB->id, 'sync_type' => 'B-sync']);

        $res = $this->actingAs($userA)->getJson('/reelsetu/studio/sync-logs');
        $res->assertOk();
        $types = collect($res->json('logs'))->pluck('sync_type')->all();
        $this->assertContains('A-sync', $types);
        $this->assertNotContains('B-sync', $types);
    }

    public function test_channel_switch_changes_videos(): void
    {
        $user = User::factory()->create();
        $account = SocialAccount::factory()->create(['user_id' => $user->id]);
        $ch1 = YouTubeChannel::factory()->create(['user_id' => $user->id, 'social_account_id' => $account->id, 'title' => 'One']);
        $ch2 = YouTubeChannel::factory()->create(['user_id' => $user->id, 'social_account_id' => $account->id, 'title' => 'Two']);
        YouTubeVideo::factory()->create(['channel_id' => $ch1->id, 'user_id' => $user->id, 'title' => 'First channel video']);
        YouTubeVideo::factory()->create(['channel_id' => $ch2->id, 'user_id' => $user->id, 'title' => 'Second channel video']);

        // default (first channel)
        $res1 = $this->actingAs($user)->getJson('/reelsetu/studio/videos');
        $this->assertContains('First channel video', collect($res1->json('videos'))->pluck('title')->all());
        $this->assertNotContains('Second channel video', collect($res1->json('videos'))->pluck('title')->all());

        // switch to second channel via session
        $res2 = $this->actingAs($user)->withSession(['youtube_channel_id' => $ch2->channel_id])->getJson('/reelsetu/studio/videos');
        $this->assertContains('Second channel video', collect($res2->json('videos'))->pluck('title')->all());
        $this->assertNotContains('First channel video', collect($res2->json('videos'))->pluck('title')->all());
    }

    public function test_comment_upsert_creates_no_duplicates(): void
    {
        [$user, , $channel] = $this->makeUserWithChannel();

        YouTubeComment::updateOrCreate(['comment_id' => 'same-id'], [
            'user_id' => $user->id, 'channel_id' => $channel->id, 'author_name' => 'First',
            'text_display' => 'v1', 'text_original' => 'v1', 'published_at' => now(),
        ]);
        YouTubeComment::updateOrCreate(['comment_id' => 'same-id'], [
            'user_id' => $user->id, 'channel_id' => $channel->id, 'author_name' => 'Second',
            'text_display' => 'v2', 'text_original' => 'v2', 'published_at' => now(),
        ]);

        $this->assertSame(1, YouTubeComment::where('comment_id', 'same-id')->count());
        $this->assertSame('Second', YouTubeComment::where('comment_id', 'same-id')->first()->author_name);
    }

    public function test_reply_saved_only_after_api_success(): void
    {
        [$user, $account, $channel] = $this->makeUserWithChannel();
        $parent = YouTubeComment::factory()->create(['channel_id' => $channel->id, 'user_id' => $user->id, 'comment_id' => 'parent-1']);

        Http::fake([
            '*youtube/v3/comments*' => Http::response([
                'id' => 'new-reply-1',
                'items' => [[
                    'id' => 'new-reply-1',
                    'snippet' => [
                        'parentId' => 'parent-1',
                        'authorDisplayName' => 'Me',
                        'authorChannelId' => ['value' => $account->provider_id],
                        'textDisplay' => 'hello',
                        'textOriginal' => 'hello',
                        'publishedAt' => now()->toIso8601String(),
                        'likeCount' => 0,
                    ],
                ]],
            ], 200),
        ]);

        $res = $this->actingAs($user)->postJson('/reelsetu/comments/parent-1/reply', [
            'text' => 'hello',
            'platform' => 'youtube',
        ]);
        $res->assertOk();
        $this->assertDatabaseHas('youtube_comments', ['comment_id' => 'new-reply-1', 'parent_id' => 'parent-1']);
    }

    public function test_reply_not_saved_when_api_fails(): void
    {
        [$user, , $channel] = $this->makeUserWithChannel();
        YouTubeComment::factory()->create(['channel_id' => $channel->id, 'user_id' => $user->id, 'comment_id' => 'parent-2']);

        Http::fake([
            '*youtube/v3/comments*' => Http::response(['error' => ['message' => 'bad']], 500),
        ]);

        $res = $this->actingAs($user)->postJson('/reelsetu/comments/parent-2/reply', [
            'text' => 'hello',
            'platform' => 'youtube',
        ]);
        $res->assertStatus(500);
        $this->assertDatabaseMissing('youtube_comments', ['parent_id' => 'parent-2']);
    }

    public function test_sync_cooldown_blocks_second_call(): void
    {
        [$user] = $this->makeUserWithChannel();

        Http::fake(['*' => Http::response([], 200)]);

        $first = $this->actingAs($user)->postJson('/reelsetu/studio/sync');
        $first->assertOk();

        $second = $this->actingAs($user)->postJson('/reelsetu/studio/sync');
        $second->assertStatus(429);
        $this->assertTrue((bool) $second->json('cooldown'));
    }
}
