<?php

namespace App\Jobs;

use App\Models\SocialAccount;
use App\Models\YouTubeSyncLog;
use App\Models\User;
use App\Services\GoogleApiService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class YouTubeSyncJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 300;
    public int $tries = 2;

    public function __construct(
        public int $userId,
        public ?int $channelId = null,
        public string $syncType = 'full'
    ) {}

    public function handle(GoogleApiService $googleApi): void
    {
        $user = User::find($this->userId);
        if (!$user) {
            return;
        }

        $account = SocialAccount::where('user_id', $this->userId)
            ->active()
            ->provider('youtube')
            ->first();

        if (!$account) {
            return;
        }

        $channel = $this->channelId
            ? $user->youtubeChannels()->find($this->channelId)
            : $account->youtubeChannels()->first();

        if (!$channel) {
            return;
        }

        $log = YouTubeSyncLog::create([
            'user_id' => $this->userId,
            'channel_id' => $channel->id,
            'sync_type' => $this->syncType,
            'status' => 'started',
            'quota_units_used' => 0,
            'items_processed' => 0,
            'items_failed' => 0,
            'started_at' => now(),
            'metadata' => ['sync_type' => $this->syncType],
        ]);

        try {
            $accessToken = $googleApi->getValidAccessToken($account);
            if (!$accessToken) {
                throw new \Exception('No valid access token');
            }

            $totalQuota = 0;
            $totalProcessed = 0;
            $totalFailed = 0;

            // Sync channel info
            if ($this->syncType === 'full' || $this->syncType === 'channel') {
                $result = $this->syncChannel($googleApi, $account, $channel);
                $totalQuota += $result['quota'] ?? 1;
                $totalProcessed += $result['processed'] ?? 1;
            }

            // Sync videos
            if ($this->syncType === 'full' || $this->syncType === 'videos') {
                $result = $this->syncVideos($googleApi, $account, $channel);
                $totalQuota += $result['quota'] ?? 50;
                $totalProcessed += $result['processed'] ?? 0;
                $totalFailed += $result['failed'] ?? 0;
            }

            // Sync analytics
            if ($this->syncType === 'full' || $this->syncType === 'analytics') {
                $result = $this->syncAnalytics($googleApi, $account, $channel);
                $totalQuota += $result['quota'] ?? 1;
                $totalProcessed += $result['processed'] ?? 0;
            }

            // Sync comments
            if ($this->syncType === 'full' || $this->syncType === 'comments') {
                $result = $this->syncComments($googleApi, $account, $channel);
                $totalQuota += $result['quota'] ?? 1;
                $totalProcessed += $result['processed'] ?? 0;
            }

            $log->update([
                'status' => 'completed',
                'quota_units_used' => $totalQuota,
                'items_processed' => $totalProcessed,
                'items_failed' => $totalFailed,
                'completed_at' => now(),
            ]);

            // Update channel last_synced_at
            $channel->update(['last_synced_at' => now()]);

        } catch (\Exception $e) {
            Log::error('YouTube sync failed', [
                'user_id' => $this->userId,
                'channel_id' => $this->channelId,
                'error' => $e->getMessage(),
            ]);

            $log->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);
        }
    }

    protected function syncChannel(GoogleApiService $googleApi, SocialAccount $account, $channel): array
    {
        $result = $googleApi->getUserChannels($account);
        if (isset($result['error']) || !$result['channels']) {
            return ['quota' => 1, 'processed' => 0];
        }

        $channelData = collect($result['channels'])->firstWhere('id', $channel->channel_id) ?? $result['channels'][0] ?? null;

        if ($channelData) {
            $channel->update([
                'title' => $channelData['title'] ?? $channel->title,
                'handle' => $channelData['handle'] ?? $channel->handle,
                'description' => $channelData['description'] ?? null,
                'custom_url' => $channelData['custom_url'] ?? ($channelData['handle'] ?? $channel->custom_url),
                'country' => $channelData['country'] ?? null,
                'published_at' => $channelData['published_at'] ?? null,
                'thumbnail_url' => $channelData['thumbnail_url'] ?? null,
                'banner_url' => $channelData['banner_url'] ?? null,
                'subscriber_count' => $channelData['subscriber_count'] ?? 0,
                'view_count' => $channelData['view_count'] ?? 0,
                'video_count' => $channelData['video_count'] ?? 0,
                'subscriber_count_hidden' => $channelData['subscriber_count_hidden'] ?? false,
                'branding_settings' => $channelData['branding_settings'] ?? null,
                'content_owner_details' => $channelData['content_owner_details'] ?? null,
                'status' => $channelData['status'] ?? null,
                'last_synced_at' => now(),
            ]);
        }

        return ['quota' => 1, 'processed' => 1];
    }

    protected function syncVideos(GoogleApiService $googleApi, SocialAccount $account, $channel): array
    {
        $videos = $googleApi->getMyVideos($account);
        $processed = 0;
        $failed = 0;
        $quota = 0;

        foreach ($videos as $videoData) {
            try {
                $channel->videos()->updateOrCreate(
                    ['video_id' => $videoData['id']],
                    [
                        'user_id' => $channel->user_id,
                        'title' => $videoData['title'] ?? 'Untitled',
                        'description' => $videoData['description'] ?? null,
                        'thumbnail_url' => $videoData['thumbnail_url'] ?? ($videoData['thumbnail'] ?? null),
                        'privacy_status' => $videoData['privacy_status'] ?? ($videoData['privacy'] ?? 'private'),
                        'published_at' => $videoData['published_at'] ?? null,
                        'duration' => $videoData['duration'] ?? null,
                        'duration_seconds' => $videoData['duration_seconds'] ?? 0,
                        'category_id' => $videoData['category_id'] ?? null,
                        'tags' => $videoData['tags'] ?? [],
                        'default_language' => $videoData['default_language'] ?? null,
                        'default_audio_language' => $videoData['default_audio_language'] ?? null,
                        'embeddable' => $videoData['embeddable'] ?? true,
                        'license' => $videoData['license'] ?? null,
                        'made_for_kids' => $videoData['made_for_kids'] ?? false,
                        'self_declared_made_for_kids' => $videoData['self_declared_made_for_kids'] ?? false,
                        'content_details' => $videoData['content_details'] ?? null,
                        'status' => $videoData['status'] ?? null,
                        'statistics_snapshot' => [
                            'view_count' => $videoData['views'] ?? 0,
                            'like_count' => $videoData['likes'] ?? 0,
                            'comment_count' => $videoData['comments'] ?? 0,
                        ],
                        'is_short' => $videoData['is_short'] ?? false,
                        'last_synced_at' => now(),
                    ]
                );
                $processed++;
                $quota += 1; // videos.list call per batch
            } catch (\Exception $e) {
                Log::error('Failed to sync video', ['video_id' => $videoData['id'] ?? 'unknown', 'error' => $e->getMessage()]);
                $failed++;
            }
        }

        return ['quota' => $quota, 'processed' => $processed, 'failed' => $failed];
    }

    protected function syncAnalytics(GoogleApiService $googleApi, SocialAccount $account, $channel): array
    {
        $analytics = $googleApi->getChannelAnalytics($account, 30);
        if (isset($analytics['error']) || !$analytics['data']) {
            return ['quota' => 1, 'processed' => 0];
        }

        foreach ($analytics['data'] as $date => $data) {
            \App\Models\YouTubeChannelAnalytics::updateOrCreate(
                ['channel_id' => $channel->id, 'date' => $date],
                [
                    'user_id' => $channel->user_id,
                    'views' => $data['views'] ?? 0,
                    'estimated_minutes_watched' => $data['estimated_minutes_watched'] ?? 0,
                    'average_view_duration_seconds' => $data['average_view_duration_seconds'] ?? 0,
                    'average_view_percentage' => $data['average_view_percentage'] ?? 0,
                    'likes' => $data['likes'] ?? 0,
                    'comments' => $data['comments'] ?? 0,
                    'shares' => $data['shares'] ?? 0,
                    'subscribers_gained' => $data['subscribers_gained'] ?? 0,
                    'subscribers_lost' => $data['subscribers_lost'] ?? 0,
                ]
            );
        }

        // Also update video-level analytics for recent videos
        $videos = $channel->videos()->where('published_at', '>=', now()->subDays(30))->get();
        foreach ($videos as $video) {
            $videoAnalytics = $googleApi->getChannelAnalytics($account, 30, $video->video_id);
            if (!isset($videoAnalytics['error']) && $videoAnalytics['data']) {
                foreach ($videoAnalytics['data'] as $date => $data) {
                    \App\Models\YouTubeVideoAnalytics::updateOrCreate(
                        ['video_id' => $video->video_id, 'date' => $date],
                        [
                            'user_id' => $channel->user_id,
                            'channel_id' => $channel->id,
                            'views' => $data['views'] ?? 0,
                            'estimated_minutes_watched' => $data['estimated_minutes_watched'] ?? 0,
                            'average_view_duration_seconds' => $data['average_view_duration_seconds'] ?? 0,
                            'average_view_percentage' => $data['average_view_percentage'] ?? 0,
                            'likes' => $data['likes'] ?? 0,
                            'comments' => $data['comments'] ?? 0,
                            'shares' => $data['shares'] ?? 0,
                            'subscribers_gained' => $data['subscribers_gained'] ?? 0,
                            'subscribers_lost' => $data['subscribers_lost'] ?? 0,
                        ]
                    );
                }
            }
        }

        return ['quota' => 1, 'processed' => 1];
    }

    protected function syncComments(GoogleApiService $googleApi, SocialAccount $account, $channel): array
    {
        $comments = $googleApi->getComments($account);
        $processed = 0;
        $quota = 1;

        $ourChannelId = $account->provider_id;
        foreach ($comments as $commentData) {
            try {
                $isOwn = isset($commentData['author_channel_id']) && $commentData['author_channel_id'] === $ourChannelId;
                $channel->comments()->updateOrCreate(
                    ['comment_id' => $commentData['id']],
                    [
                        'user_id' => $channel->user_id,
                        'video_id' => $commentData['video_id'] ?? null,
                        'parent_id' => null,
                        'author_name' => $commentData['author'] ?? 'YouTube Viewer',
                        'author_channel_id' => $commentData['author_channel_id'] ?? null,
                        'author_avatar_url' => $commentData['author_avatar_url'] ?? null,
                        'text_display' => $commentData['text_display'] ?? ($commentData['text'] ?? ''),
                        'text_original' => $commentData['text_original'] ?? ($commentData['text'] ?? ''),
                        'like_count' => $commentData['like_count'] ?? 0,
                        'reply_count' => $commentData['reply_count'] ?? 0,
                        'can_reply' => $commentData['can_reply'] ?? true,
                        'is_public' => true,
                        'is_own' => $isOwn,
                        'published_at' => !empty($commentData['published_at']) ? Carbon::parse($commentData['published_at']) : now(),
                        'updated_at_youtube' => $commentData['updated_at_youtube'] ?? null,
                        'moderation_status' => 'published',
                        'synced_at' => now(),
                    ]
                );
                $processed++;

                foreach (($commentData['replies'] ?? []) as $reply) {
                    $rOwn = isset($reply['author_channel_id']) && $reply['author_channel_id'] === $ourChannelId;
                    $channel->comments()->updateOrCreate(
                        ['comment_id' => $reply['id']],
                        [
                            'user_id' => $channel->user_id,
                            'video_id' => $commentData['video_id'] ?? null,
                            'parent_id' => $reply['parent_id'] ?? $commentData['id'],
                            'author_name' => $reply['author'] ?? 'YouTube Viewer',
                            'author_channel_id' => $reply['author_channel_id'] ?? null,
                            'author_avatar_url' => $reply['author_avatar_url'] ?? null,
                            'text_display' => $reply['text_display'] ?? ($reply['text'] ?? ''),
                            'text_original' => $reply['text_original'] ?? ($reply['text'] ?? ''),
                            'like_count' => $reply['like_count'] ?? 0,
                            'reply_count' => 0,
                            'can_reply' => $reply['can_reply'] ?? true,
                            'is_public' => true,
                            'is_own' => $rOwn,
                            'reply_to_name' => $reply['reply_to_name'] ?? null,
                            'published_at' => !empty($reply['published_at']) ? Carbon::parse($reply['published_at']) : now(),
                            'updated_at_youtube' => $reply['updated_at_youtube'] ?? null,
                            'moderation_status' => 'published',
                            'synced_at' => now(),
                        ]
                    );
                    $processed++;
                }
            } catch (\Exception $e) {
                Log::error('Failed to sync comment', ['comment_id' => $commentData['id'] ?? 'unknown', 'error' => $e->getMessage()]);
            }
        }

        return ['quota' => $quota, 'processed' => $processed];
    }
}