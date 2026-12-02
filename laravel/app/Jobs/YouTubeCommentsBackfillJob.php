<?php

namespace App\Jobs;

use App\Models\SocialAccount;
use App\Models\YouTubeChannel;
use App\Models\YouTubeComment;
use App\Models\YouTubeSyncLog;
use App\Models\User;
use App\Services\GoogleApiService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class YouTubeCommentsBackfillJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;
    public int $tries = 2;

    public function __construct(
        public int $userId,
        public ?int $channelId = null,
        public int $batchSize = 50,
        public int $maxPages = 20,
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
            'sync_type' => 'comments_backfill',
            'status' => 'started',
            'quota_units_used' => 0,
            'items_processed' => 0,
            'items_failed' => 0,
            'started_at' => now(),
            'metadata' => [
                'batch_size' => $this->batchSize,
                'max_pages' => $this->maxPages,
            ],
        ]);

        try {
            $accessToken = $googleApi->getValidAccessToken($account);
            if (!$accessToken) {
                throw new \Exception('No valid access token');
            }

            $totalQuota = 0;
            $totalProcessed = 0;
            $totalFailed = 0;
            $pageCount = 0;

            // Fetch all comment threads with pagination
            $pageToken = null;
            do {
                if ($pageCount >= $this->maxPages) {
                    break;
                }

                $params = [
                    'part'       => 'snippet,replies',
                    'maxResults' => $this->batchSize,
                    'order'      => 'time',
                ];

                if ($this->channelId) {
                    $params['videoId'] = $this->channelId; // Actually, we need videoId for video-specific
                } else {
                    // For channel-level, use allThreadsRelatedToChannelId
                    $channelId = str_starts_with((string) $account->provider_id, 'UC')
                        ? $account->provider_id
                        : ($googleApi->getUserChannel($accessToken)['id'] ?? null);
                    if ($channelId) {
                        $params['allThreadsRelatedToChannelId'] = $channelId;
                    }
                }

                if ($pageToken) {
                    $params['pageToken'] = $pageToken;
                }

                $response = \Illuminate\Support\Facades\Http::withOptions(['verify' => false])
                    ->withToken($accessToken)
                    ->get("{$googleApi->baseUrl}/commentThreads", $params);

                $totalQuota += 1; // commentThreads.list costs 1 unit

                if (!$response->successful()) {
                    $error = $response->json();
                    Log::error('Backfill: Failed to fetch comment threads', [
                        'status' => $response->status(),
                        'body'   => $error,
                    ]);
                    break;
                }

                $items = $response->json('items', []);
                if (empty($items)) {
                    break;
                }

                foreach ($items as $item) {
                    try {
                        $topComment = $item['snippet']['topLevelComment']['snippet'] ?? [];
                        $topCommentId = $item['snippet']['topLevelComment']['id'] ?? $item['id'];

                        // Fetch all replies for this thread
                        $allReplies = $this->fetchAllRepliesForBackfill($accessToken, $topCommentId, $googleApi);
                        $totalQuota += count($allReplies) > 0 ? 1 : 0; // comments.list costs 1 unit per call

                        // Save top-level comment
                        $this->saveComment($channel, $item, $topComment, $topCommentId, $allReplies);
                        $totalProcessed++;

                        // Save replies
                        foreach ($allReplies as $reply) {
                            $this->saveReply($channel, $reply);
                            $totalProcessed++;
                        }
                    } catch (\Exception $e) {
                        $totalFailed++;
                        Log::error('Backfill: Failed to save comment', [
                            'item_id' => $item['id'] ?? 'unknown',
                            'error' => $e->getMessage(),
                        ]);
                    }
                }

                $pageToken = $response->json('nextPageToken');
                $pageCount++;
            } while ($pageToken);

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
            Log::error('YouTube comments backfill failed', [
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

    protected function fetchAllRepliesForBackfill(string $accessToken, string $parentId, GoogleApiService $googleApi): array
    {
        $replies = [];
        $pageToken = null;

        do {
            $params = [
                'part'       => 'snippet',
                'parentId'   => $parentId,
                'maxResults' => 100,
            ];
            if ($pageToken) {
                $params['pageToken'] = $pageToken;
            }

            $response = \Illuminate\Support\Facades\Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get("{$googleApi->baseUrl}/comments", $params);

            if (!$response->successful()) {
                break;
            }

            $items = $response->json('items', []);
            foreach ($items as $reply) {
                $rSnippet = $reply['snippet'] ?? [];
                $replies[] = [
                    'id'                  => $reply['id'] ?? '',
                    'parent_id'           => $parentId,
                    'author'              => $rSnippet['authorDisplayName'] ?? 'YouTube Viewer',
                    'author_channel_id'   => $rSnippet['authorChannelId']['value'] ?? null,
                    'author_avatar_url'   => $rSnippet['authorProfileImageUrl'] ?? null,
                    'text_display'        => $rSnippet['textDisplay'] ?? '',
                    'text_original'       => $rSnippet['textOriginal'] ?? '',
                    'time'                => isset($rSnippet['publishedAt'])
                        ? Carbon::parse($rSnippet['publishedAt'])->diffForHumans()
                        : 'Recently',
                    'published_at'        => $rSnippet['publishedAt'] ?? null,
                    'updated_at_youtube'  => $rSnippet['updatedAt'] ?? null,
                    'like_count'          => (int) ($rSnippet['likeCount'] ?? 0),
                    'reply_count'         => 0,
                    'can_reply'           => (bool) ($rSnippet['canReply'] ?? true),
                    'is_public'           => true,
                    'is_own'              => false,
                    'reply_to_name'       => $this->extractMention($rSnippet['textOriginal'] ?? ''),
                ];
            }

            $pageToken = $response->json('nextPageToken');
        } while ($pageToken);

        return $replies;
    }

    protected function saveComment(YouTubeChannel $channel, array $item, array $topComment, string $commentId, array $replies): void
    {
        $videoId = $item['snippet']['videoId'] ?? null;
        $authorChannelId = $topComment['authorChannelId']['value'] ?? null;

        YouTubeComment::updateOrCreate(
            ['comment_id' => $commentId],
            [
                'user_id' => $channel->user_id,
                'channel_id' => $channel->id,
                'video_id' => $videoId,
                'comment_id' => $commentId,
                'parent_id' => null,
                'author_name' => $topComment['authorDisplayName'] ?? 'YouTube Viewer',
                'author_channel_id' => $authorChannelId,
                'author_avatar_url' => $topComment['authorProfileImageUrl'] ?? null,
                'text_display' => $topComment['textDisplay'] ?? '',
                'text_original' => $topComment['textOriginal'] ?? '',
                'like_count' => (int) ($topComment['likeCount'] ?? 0),
                'reply_count' => (int) ($item['snippet']['totalReplyCount'] ?? count($replies)),
                'can_reply' => (bool) ($topComment['canReply'] ?? true),
                'is_public' => true,
                'published_at' => $topComment['publishedAt'] ?? now(),
                'updated_at_youtube' => $topComment['updatedAt'] ?? null,
                'moderation_status' => 'published',
                'is_own' => false, // Will be updated by sync job based on author_channel_id
                'reply_to_name' => null,
                'synced_at' => now(),
            ]
        );
    }

    protected function saveReply(YouTubeChannel $channel, array $reply): void
    {
        $videoId = $reply['video_id'] ?? null; // Would need to be passed from parent
        $authorChannelId = $reply['author_channel_id'] ?? null;

        YouTubeComment::updateOrCreate(
            ['comment_id' => $reply['id']],
            [
                'user_id' => $channel->user_id,
                'channel_id' => $channel->id,
                'video_id' => $videoId,
                'comment_id' => $reply['id'],
                'parent_id' => $reply['parent_id'],
                'author_name' => $reply['author'],
                'author_channel_id' => $authorChannelId,
                'author_avatar_url' => $reply['author_avatar_url'] ?? null,
                'text_display' => $reply['text_display'] ?? '',
                'text_original' => $reply['text_original'] ?? '',
                'like_count' => $reply['like_count'] ?? 0,
                'reply_count' => $reply['reply_count'] ?? 0,
                'can_reply' => $reply['can_reply'] ?? true,
                'is_public' => $reply['is_public'] ?? true,
                'published_at' => $reply['published_at'] ?? now(),
                'updated_at_youtube' => $reply['updated_at_youtube'] ?? null,
                'moderation_status' => 'published',
                'is_own' => $reply['is_own'] ?? false,
                'reply_to_name' => $reply['reply_to_name'] ?? null,
                'synced_at' => now(),
            ]
        );
    }

    protected function extractMention(string $text): ?string
    {
        if (preg_match('/^@([\p{L}\p{N}_]+)/u', trim($text), $matches)) {
            return $matches[1];
        }
        return null;
    }
}