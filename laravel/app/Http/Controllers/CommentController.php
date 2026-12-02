<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\YouTubeComment;
use App\Models\YouTubeChannel;
use App\Services\GoogleApiService;
use App\Services\MetaApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class CommentController extends Controller
{
    public function reply(Request $request, string $commentId)
    {
        $request->validate([
            'text' => ['required', 'string', 'max:2000'],
            'platform' => ['required', 'string', 'in:facebook,instagram,youtube'],
            'video_id' => ['nullable', 'string'],
        ]);

        $user = Auth::user();
        $platform = $request->input('platform');
        $text = $request->input('text');
        $videoId = $request->input('video_id');

        $account = SocialAccount::where('user_id', $user->id)
            ->active()
            ->provider($platform)
            ->first();

        if (!$account) {
            return response()->json(['message' => "No connected {$platform} account found"], 422);
        }

        try {
            $result = match ($platform) {
                'facebook', 'instagram' => $this->replyMeta($account, $commentId, $text),
                'youtube' => $this->replyYouTube($account, $commentId, $text, $videoId),
            };

            if ($result) {
                return response()->json(['message' => 'Reply posted successfully']);
            }

            return response()->json(['message' => 'Failed to post reply'], 500);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    protected function replyMeta(SocialAccount $account, string $commentId, string $text): ?string
    {
        $metaApi = app(MetaApiService::class);
        return $metaApi->replyToComment($account->access_token, $commentId, $text);
    }

    protected function replyYouTube(SocialAccount $account, string $commentId, string $text, ?string $videoId = null): ?string
    {
        $googleApi = app(GoogleApiService::class);
        $replyId = $googleApi->replyToComment($account, $commentId, $text);

        if ($replyId) {
            // Persist the reply to MySQL after successful API call
            $this->persistYouTubeReply($account, $commentId, $replyId, $text);
        }

        return $replyId;
    }

    protected function persistYouTubeReply(SocialAccount $account, string $parentCommentId, string $replyId, string $text): void
    {
        try {
            $googleApi = app(GoogleApiService::class);
            $accessToken = $googleApi->getValidAccessToken($account);

            if (!$accessToken) {
                return;
            }

            // Fetch the reply details from YouTube
            $response = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get("{$googleApi->baseUrl}/comments", [
                    'part' => 'snippet',
                    'id' => $replyId,
                ]);

            if (!$response->successful()) {
                return;
            }

            $reply = $response->json('items.0');
            if (!$reply) {
                return;
            }

            $snippet = $reply['snippet'] ?? [];
            $parentId = $snippet['parentId'] ?? null;

            // Get the channel for this account
            $channel = YouTubeChannel::where('social_account_id', $account->id)->first();
            if (!$channel) {
                return;
            }

            // Determine if this is our own reply (by checking author channel ID)
            $ourChannelId = $account->provider_id;
            $authorChannelId = $snippet['authorChannelId']['value'] ?? null;
            $isOwn = $authorChannelId && $authorChannelId === $ourChannelId;

            // Upsert the reply
            DB::transaction(function () use ($replyId, $parentId, $snippet, $channel, $isOwn, $text) {
                YouTubeComment::updateOrCreate(
                    ['comment_id' => $replyId],
                    [
                        'user_id' => $channel->user_id,
                        'channel_id' => $channel->id,
                        'video_id' => $snippet['videoId'] ?? null,
                        'comment_id' => $replyId,
                        'parent_id' => $parentId,
                        'author_name' => $snippet['authorDisplayName'] ?? 'YouTube Viewer',
                        'author_channel_id' => $snippet['authorChannelId']['value'] ?? null,
                        'author_avatar_url' => $snippet['authorProfileImageUrl'] ?? null,
                        'text_display' => $snippet['textDisplay'] ?? '',
                        'text_original' => $snippet['textOriginal'] ?? '',
                        'like_count' => (int) ($snippet['likeCount'] ?? 0),
                        'reply_count' => 0,
                        'can_reply' => (bool) ($snippet['canReply'] ?? true),
                        'is_public' => true,
                        'published_at' => $snippet['publishedAt'] ?? now(),
                        'updated_at_youtube' => $snippet['updatedAt'] ?? null,
                        'moderation_status' => 'published',
                        'is_own' => $isOwn,
                        'reply_to_name' => $this->extractMention($snippet['textOriginal'] ?? ''),
                        'synced_at' => now(),
                    ]
                );

                // Increment parent's reply count
                if ($parentId) {
                    YouTubeComment::where('comment_id', $parentId)->increment('reply_count');
                }
            });
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Failed to persist YouTube reply', [
                'reply_id' => $replyId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function extractMention(string $text): ?string
    {
        if (preg_match('/^@([\p{L}\p{N}_]+)/u', trim($text), $matches)) {
            return $matches[1];
        }
        return null;
    }

    public function like(Request $request, string $commentId)
    {
        // The official YouTube Data API v3 does not expose an endpoint to like
        // a comment, so this cannot be persisted to YouTube. The UI treats the
        // like as a local toggle. Return a clear, non-error response.
        return response()->json([
            'success' => false,
            'supported' => false,
            'message' => 'Liking YouTube comments is not supported by the official API.',
        ], 200);
    }
}