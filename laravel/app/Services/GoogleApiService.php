<?php

namespace App\Services;

use App\Models\SocialAccount;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleApiService
{
    public string $baseUrl = 'https://www.googleapis.com/youtube/v3';
    protected ?string $clientId;
    protected ?string $clientSecret;
    protected ?string $redirectUri;

    public function __construct()
    {
        $this->clientId = config('services.google.client_id') ?: env('GOOGLE_CLIENT_ID') ?: null;
        $this->clientSecret = config('services.google.client_secret') ?: env('GOOGLE_CLIENT_SECRET') ?: null;
        $this->redirectUri = config('services.google.redirect_uri') ?: env('GOOGLE_REDIRECT_URI') ?: null;
    }

    public function getUserChannel(string $accessToken): ?array
    {
        try {
            $response = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get("{$this->baseUrl}/channels", [
                'part' => 'snippet,contentDetails,statistics,brandingSettings',
                'mine' => 'true',
            ]);

            if (!$response->successful()) {
                Log::error('Failed to fetch user channel', [
                    'status' => $response->status(),
                    'body' => $response->json(),
                ]);
                return null;
            }

            $items = $response->json('items', []);

            return $items[0] ?? null;
        } catch (\Exception $e) {
            Log::error('Error fetching user channel', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function refreshAccessToken(string $refreshToken): ?array
    {
        try {
            $response = Http::withOptions(['verify' => false])
                ->asForm()->post('https://oauth2.googleapis.com/token', [
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'refresh_token' => $refreshToken,
                'grant_type' => 'refresh_token',
            ]);

            if (!$response->successful()) {
                Log::error('Failed to refresh Google token', [
                    'status' => $response->status(),
                    'body' => $response->json(),
                ]);
                return null;
            }

            $data = $response->json();
            $expiresIn = $data['expires_in'] ?? 3600;

            return [
                'access_token' => $data['access_token'],
                'expires_at' => now()->addSeconds($expiresIn),
            ];
        } catch (\Exception $e) {
            Log::error('Error refreshing Google access token', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function getValidAccessToken(SocialAccount $account): ?string
    {
        if (!$account->isTokenExpired()) {
            return $account->access_token;
        }

        if (!$account->refresh_token) {
            return null;
        }

        $result = $this->refreshAccessToken($account->refresh_token);

        if (!$result) {
            // Mark the account as needing reconnect (expired/invalid refresh token).
            try {
                $meta = $account->metadata ?? [];
                $meta['reconnect_required'] = true;
                $account->update(['metadata' => $meta]);
            } catch (\Throwable $e) {
                // ignore
            }
            return null;
        }

        $account->update([
            'access_token' => $result['access_token'],
            'token_expires_at' => $result['expires_at'],
        ]);

        // Clear the reconnect flag on success.
        if (!empty($account->metadata['reconnect_required'])) {
            $meta = $account->metadata;
            unset($meta['reconnect_required']);
            $account->update(['metadata' => $meta]);
        }

        return $result['access_token'];
    }

    public function uploadVideo(SocialAccount $account, string $videoPath, array $metadata): array
    {
        $accessToken = $this->getValidAccessToken($account);

        if (!$accessToken || !file_exists($videoPath)) {
            return ['video_id' => null, 'error' => 'Missing access token or video file', 'error_code' => 'invalid_input'];
        }

        try {
            $cleanTags = array_values(array_filter(array_map(function ($tag) {
                return trim(ltrim((string) $tag, '#'));
            }, $metadata['tags'] ?? [])));

            $status = [
                'privacyStatus' => $metadata['privacy'] ?? 'private',
                'selfDeclaredMadeForKids' => (bool) ($metadata['made_for_kids'] ?? false),
            ];
            if (array_key_exists('contains_synthetic', $metadata)) {
                $status['containsSyntheticMedia'] = (bool) $metadata['contains_synthetic'];
            }
            if (!empty($metadata['publish_at'])) {
                $status['privacyStatus'] = 'private';
                $status['publishAt'] = \Carbon\Carbon::parse($metadata['publish_at'])->toRfc3339String();
            }

            $snippet = [
                'title'       => mb_substr(trim($metadata['title'] ?? 'Untitled'), 0, 100),
                'description' => (string) ($metadata['description'] ?? ''),
                'categoryId'  => (string) ($metadata['category_id'] ?? '22'),
            ];
            if (!empty($cleanTags)) {
                $snippet['tags'] = $cleanTags;
            }

            $fileSize = filesize($videoPath);
            $mimeType = mime_content_type($videoPath) ?: 'video/mp4';

            $client = new \GuzzleHttp\Client([
                'verify'      => false,
                'http_errors' => false,
                'timeout'     => 600,
            ]);

            $host = 'www.googleapis.com';
            $path = '/upload/youtube/v3/videos?uploadType=resumable&part=snippet,status';
            $url  = 'https://' . $host . $path;

            $initResponse = $client->post($url, [
                'headers' => [
                    'Authorization'           => 'Bearer ' . $accessToken,
                    'Content-Type'            => 'application/json; charset=UTF-8',
                    'X-Upload-Content-Type'   => $mimeType,
                    'X-Upload-Content-Length' => (string) $fileSize,
                ],
                'json' => [
                    'snippet' => $snippet,
                    'status'  => $status,
                ],
            ]);

            if ($initResponse->getStatusCode() !== 200) {
                $body = json_decode((string) $initResponse->getBody(), true);
                $reason = $body['error']['errors'][0]['reason'] ?? ($body['error']['message'] ?? 'init_failed');
                Log::error('Failed to initiate YouTube upload', ['status' => $initResponse->getStatusCode(), 'body' => $body]);
                return ['video_id' => null, 'error' => $body['error']['message'] ?? 'Failed to start upload', 'error_code' => $reason];
            }

            $uploadUrl = $initResponse->getHeaderLine('Location');
            if (!$uploadUrl) {
                return ['video_id' => null, 'error' => 'No upload URL returned', 'error_code' => 'no_upload_url'];
            }

            // Chunked resumable upload (1 MB chunks; multiple of 256 KB).
            $chunkSize = 1024 * 1024;
            $uploadId = $metadata['upload_id'] ?? null;
            $progressKey = $uploadId ? 'yt_upload_progress:' . $uploadId : null;
            $handle = fopen($videoPath, 'rb');
            $offset = 0;
            $uploadBody = null;

            while (!feof($handle)) {
                $chunk = fread($handle, $chunkSize);
                $len = strlen($chunk);
                if ($len === 0) {
                    break;
                }
                $end = $offset + $len - 1;
                $resp = $client->put($uploadUrl, [
                    'headers' => [
                        'Authorization'  => 'Bearer ' . $accessToken,
                        'Content-Type'   => $mimeType,
                        'Content-Range'  => "bytes {$offset}-{$end}/{$fileSize}",
                        'Content-Length' => (string) $len,
                    ],
                    'body' => $chunk,
                ]);
                $code = $resp->getStatusCode();

                if (in_array($code, [200, 201])) {
                    $uploadBody = json_decode((string) $resp->getBody(), true);
                    if ($progressKey) {
                        Cache::put($progressKey, 100, 600);
                    }
                    break;
                }
                if ($code === 308) {
                    $offset = $end + 1;
                    if ($progressKey) {
                        Cache::put($progressKey, (int) floor(($offset / max($fileSize, 1)) * 100), 600);
                    }
                    continue;
                }

                $errBody = json_decode((string) $resp->getBody(), true);
                $reason = $errBody['error']['errors'][0]['reason'] ?? ($errBody['error']['message'] ?? 'upload_failed');
                Log::error('Failed to upload video binary to YouTube', ['status' => $code, 'body' => $errBody]);
                fclose($handle);
                return ['video_id' => null, 'error' => $errBody['error']['message'] ?? 'Upload failed', 'error_code' => $reason];
            }

            fclose($handle);

            if (empty($uploadBody['id'])) {
                return ['video_id' => null, 'error' => 'Upload did not return a video id', 'error_code' => 'no_video_id'];
            }

            return ['video_id' => $uploadBody['id'], 'error' => null, 'error_code' => null, 'response' => $uploadBody];
        } catch (\Exception $e) {
            Log::error('Error uploading video to YouTube', ['error' => $e->getMessage()]);
            return ['video_id' => null, 'error' => $e->getMessage(), 'error_code' => 'exception'];
        }
    }

    /**
     * Set a custom thumbnail (needs channel phone verification).
     */
    public function uploadThumbnail(SocialAccount $account, string $videoId, string $imagePath): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken || !file_exists($imagePath)) {
            return ['success' => false, 'error' => 'Missing access token or image'];
        }

        try {
            $content = file_get_contents($imagePath);
            $mime = mime_content_type($imagePath) ?: 'image/jpeg';

            $res = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->withBody($content, $mime)
                ->post('https://www.googleapis.com/upload/youtube/v3/thumbnails/set?videoId=' . urlencode($videoId));

            if (!$res->successful()) {
                $reason = $res->json('error.errors.0.reason') ?? $res->json('error.message') ?? 'thumbnail_failed';
                return ['success' => false, 'error' => $reason];
            }

            return ['success' => true];
        } catch (\Exception $e) {
            Log::error('Error uploading thumbnail', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Video categories for a region (cached 24h).
     */
    public function getVideoCategories(SocialAccount $account, string $region = 'IN'): array
    {
        $cacheKey = 'yt_categories_' . strtoupper($region);
        return Cache::remember($cacheKey, 86400, function () use ($account, $region) {
            $accessToken = $this->getValidAccessToken($account);
            if (!$accessToken) {
                return [];
            }
            try {
                $res = Http::withOptions(['verify' => false])
                    ->withToken($accessToken)
                    ->get("https://www.googleapis.com/youtube/v3/videoCategories", [
                        'part' => 'snippet',
                        'regionCode' => strtoupper($region),
                    ]);
                if (!$res->successful()) {
                    return [];
                }
                return collect($res->json('items', []))->map(fn($c) => [
                    'id' => $c['id'] ?? '',
                    'title' => $c['snippet']['title'] ?? '',
                    'assignable' => (bool) ($c['snippet']['assignable'] ?? true),
                ])->filter(fn($c) => $c['assignable'])->values()->toArray();
            } catch (\Exception $e) {
                return [];
            }
        });
    }


    public function getVideoAnalytics(SocialAccount $account, ?string $videoId = null, int $days = 30): array
    {
        $accessToken = $this->getValidAccessToken($account);

        if (!$accessToken) {
            return [];
        }

        try {
            $params = [
                'ids'        => 'channel==MINE',
                'metrics'    => 'views,estimatedMinutesWatched,averageViewDuration,likes,comments,shares,subscribersGained',
                'dimensions' => 'day',
                'startDate'  => now()->subDays($days)->format('Y-m-d'),
                'endDate'    => now()->format('Y-m-d'),
                'sort'       => 'day',
            ];

            if ($videoId) {
                $params['filters'] = 'video==' . $videoId;
            }

            $response = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get('https://youtubeanalytics.googleapis.com/v2/reports', $params);

            if (!$response->successful()) {
                Log::error('Failed to fetch YouTube analytics', [
                    'status' => $response->status(),
                    'body'   => $response->json(),
                ]);
                return [];
            }

            $rows = $response->json('rows', []);
            $formatted = [];
            foreach ($rows as $row) {
                $date = $row[0];
                $formatted[$date] = [
                    'date'     => $date,
                    'views'    => (int) ($row[1] ?? 0),
                    'minutes'  => (float) ($row[2] ?? 0),
                    'likes'    => (int) ($row[4] ?? 0),
                    'comments' => (int) ($row[5] ?? 0),
                ];
            }

            return $formatted;
        } catch (\Exception $e) {
            Log::error('Error fetching YouTube analytics', ['error' => $e->getMessage()]);
            return [];
        }
    }

    public function getComments(SocialAccount $account, ?string $videoId = null): array
    {
        $accessToken = $this->getValidAccessToken($account);

        if (!$accessToken) {
            return [];
        }

        try {
            $params = [
                'part'       => 'snippet,replies',
                'maxResults' => 50,
                'order'      => 'time',
            ];

            if ($videoId) {
                $params['videoId'] = $videoId;
            } else {
                $channelId = str_starts_with((string) $account->provider_id, 'UC')
                    ? $account->provider_id
                    : ($this->getUserChannel($accessToken)['id'] ?? null);

                if (!$channelId) {
                    return [];
                }
                $params['allThreadsRelatedToChannelId'] = $channelId;
            }

            $response = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get("{$this->baseUrl}/commentThreads", $params);

            if (!$response->successful()) {
                Log::error('Failed to fetch YouTube comments', [
                    'status' => $response->status(),
                    'body'   => $response->json(),
                ]);
                return [];
            }

            $items = $response->json('items', []);
            $comments = [];

            foreach ($items as $item) {
                $topComment = $item['snippet']['topLevelComment']['snippet'] ?? [];
                $topCommentId = $item['snippet']['topLevelComment']['id'] ?? $item['id'];

                // Fetch ALL replies for this thread (not just the first few)
                $allReplies = $this->fetchAllReplies($accessToken, $topCommentId);

                $comments[] = [
                    'id'                  => $topCommentId,
                    'platform'            => 'youtube',
                    'icon'                => '▶',
                    'author'              => $topComment['authorDisplayName'] ?? 'YouTube Viewer',
                    'author_channel_id'   => $topComment['authorChannelId']['value'] ?? null,
                    'author_avatar_url'   => $topComment['authorProfileImageUrl'] ?? null,
                    'text_display'        => $topComment['textDisplay'] ?? '',
                    'text_original'       => $topComment['textOriginal'] ?? '',
                    'time'                => isset($topComment['publishedAt'])
                        ? \Carbon\Carbon::parse($topComment['publishedAt'])->diffForHumans()
                        : 'Recently',
                    'published_at'        => $topComment['publishedAt'] ?? null,
                    'updated_at_youtube'  => $topComment['updatedAt'] ?? null,
                    'like_count'          => (int) ($topComment['likeCount'] ?? 0),
                    'reply_count'         => (int) ($item['snippet']['totalReplyCount'] ?? 0),
                    'can_reply'           => (bool) ($topComment['canReply'] ?? true),
                    'is_public'           => true,
                    'is_own'              => false, // Will be set by sync job based on author_channel_id
                    'video_id'            => $item['snippet']['videoId'] ?? null,
                    'video_thumbnail'     => $item['snippet']['thumbnails']['default']['url'] ?? null,
                    'replies'             => $allReplies,
                ];
            }

            return $comments;
        } catch (\Exception $e) {
            Log::error('Error fetching YouTube comments', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Fetch ALL replies for a top-level comment (handles pagination)
     */
    protected function fetchAllReplies(string $accessToken, string $parentId): array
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

            $response = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get("{$this->baseUrl}/comments", $params);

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
                        ? \Carbon\Carbon::parse($rSnippet['publishedAt'])->diffForHumans()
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

    /**
     * Extract @mention from comment text for "replying to @name" label
     */
    protected function extractMention(string $text): ?string
    {
        if (preg_match('/^@([\p{L}\p{N}_]+)/u', trim($text), $matches)) {
            return $matches[1];
        }
        return null;
    }

    public function getVideoComments(SocialAccount $account, string $videoId): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return [];
        }

        try {
            $response = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get("{$this->baseUrl}/commentThreads", [
                    'part'       => 'snippet,replies',
                    'videoId'    => $videoId,
                    'maxResults' => 50,
                    'order'      => 'time',
                ]);

            if (!$response->successful()) {
                Log::error('Failed to fetch video comments', [
                    'status' => $response->status(),
                    'body'   => $response->json(),
                ]);
                return [];
            }

            $videoInfo = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get("{$this->baseUrl}/videos", [
                    'part' => 'snippet',
                    'id'   => $videoId,
                ]);
            $videoSnippet = $videoInfo->successful() ? ($videoInfo->json('items.0.snippet') ?? []) : [];
            $videoTitle = $videoSnippet['title'] ?? 'Video';
            $videoThumb = $videoSnippet['thumbnails']['medium']['url'] ?? $videoSnippet['thumbnails']['default']['url'] ?? '';

            $items = $response->json('items', []);
            $comments = [];

            foreach ($items as $item) {
                $topComment = $item['snippet']['topLevelComment']['snippet'] ?? [];
                $topCommentId = $item['snippet']['topLevelComment']['id'] ?? $item['id'];

                // Fetch ALL replies for this thread (not just the first few)
                $allReplies = $this->fetchAllReplies($accessToken, $topCommentId);

                $comments[] = [
                    'id'                  => $topCommentId,
                    'author'              => $topComment['authorDisplayName'] ?? 'YouTube Viewer',
                    'author_channel_id'   => $topComment['authorChannelId']['value'] ?? null,
                    'author_avatar_url'   => $topComment['authorProfileImageUrl'] ?? null,
                    'text_display'        => $topComment['textDisplay'] ?? '',
                    'text_original'       => $topComment['textOriginal'] ?? '',
                    'time'                => isset($topComment['publishedAt'])
                        ? \Carbon\Carbon::parse($topComment['publishedAt'])->diffForHumans()
                        : 'Recently',
                    'published_at'        => $topComment['publishedAt'] ?? null,
                    'updated_at_youtube'  => $topComment['updatedAt'] ?? null,
                    'like_count'          => (int) ($topComment['likeCount'] ?? 0),
                    'reply_count'         => (int) ($item['snippet']['totalReplyCount'] ?? 0),
                    'can_reply'           => (bool) ($topComment['canReply'] ?? true),
                    'is_public'           => true,
                    'is_own'              => false,
                    'video_id'            => $videoId,
                    'video_title'         => $videoTitle,
                    'video_thumbnail'     => $videoThumb,
                    'replies'             => $allReplies,
                ];
            }

            return $comments;
        } catch (\Exception $e) {
            Log::error('Error fetching video comments', ['error' => $e->getMessage()]);
            return [];
        }
    }

    public function getMyVideos(SocialAccount $account, int $maxResults = 25): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return [];
        }

        try {
            $channel = $this->getUserChannel($accessToken);
            $playlistId = $channel['contentDetails']['relatedPlaylists']['uploads'] ?? null;
            if (!$playlistId) {
                return [];
            }

            $listResponse = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get("{$this->baseUrl}/playlistItems", [
                    'part'       => 'contentDetails',
                    'playlistId' => $playlistId,
                    'maxResults' => $maxResults,
                ]);

            if (!$listResponse->successful()) {
                Log::error('Failed to fetch uploads playlist', [
                    'status' => $listResponse->status(),
                    'body'   => $listResponse->json(),
                ]);
                return [];
            }

            $ids = collect($listResponse->json('items', []))
                ->pluck('contentDetails.videoId')
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (empty($ids)) {
                return [];
            }

            $statsResponse = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get("{$this->baseUrl}/videos", [
                    'part'       => 'snippet,statistics,contentDetails,status',
                    'id'         => implode(',', $ids),
                    'maxResults' => $maxResults,
                ]);

            if (!$statsResponse->successful()) {
                Log::error('Failed to fetch video statistics', [
                    'status' => $statsResponse->status(),
                    'body'   => $statsResponse->json(),
                ]);
                return [];
            }

            return collect($statsResponse->json('items', []))->map(function ($item) {
                $snippet = $item['snippet'] ?? [];
                $stats = $item['statistics'] ?? [];
                $content = $item['contentDetails'] ?? [];
                $status = $item['status'] ?? [];
                $published = $snippet['publishedAt'] ?? null;

                $privacy = $status['privacyStatus'] ?? 'public';
                $madeForKids = $status['madeForKids'] ?? false;

                $durationSeconds = 0;
                try {
                    if (!empty($content['duration'])) {
                        $di = new \DateInterval($content['duration']);
                        $durationSeconds = ($di->d * 86400) + ($di->h * 3600) + ($di->i * 60) + $di->s;
                    }
                } catch (\Exception $e) {
                    $durationSeconds = 0;
                }

                $thumb = $snippet['thumbnails']['medium']['url']
                    ?? $snippet['thumbnails']['high']['url']
                    ?? $snippet['thumbnails']['default']['url'] ?? '';

                return [
                    'id'              => $item['id'] ?? '',
                    'title'           => $snippet['title'] ?? 'Untitled',
                    'description'     => mb_substr($snippet['description'] ?? '', 0, 200),
                    'thumbnail'       => $thumb,
                    'thumbnail_url'   => $thumb,
                    'views'           => (int) ($stats['viewCount'] ?? 0),
                    'likes'           => (int) ($stats['likeCount'] ?? 0),
                    'comments'        => (int) ($stats['commentCount'] ?? 0),
                    'duration'        => $this->formatDuration($content['duration'] ?? ''),
                    'duration_seconds' => $durationSeconds,
                    'published'       => $published ? \Carbon\Carbon::parse($published)->diffForHumans() : 'Recently',
                    'published_at'    => $published,
                    'privacy'         => $privacy,
                    'privacy_status'  => $privacy,
                    'category_id'     => $snippet['categoryId'] ?? null,
                    'tags'            => $snippet['tags'] ?? [],
                    'is_short'        => false, // official Shorts classification requires Analytics creatorContentType (Phase 2)
                    'embeddable'      => (bool) ($status['embeddable'] ?? true),
                    'monetized'       => $privacy === 'public' && !$madeForKids,
                    'studio_url'      => 'https://studio.youtube.com/video/' . ($item['id'] ?? '') . '/monetization',
                ];
            })->sortByDesc('views')->values()->toArray();
        } catch (\Exception $e) {
            Log::error('Error fetching YouTube videos', ['error' => $e->getMessage()]);
            return [];
        }
    }

    protected function formatDuration(string $iso): string
    {
        if ($iso === '') {
            return '0:00';
        }
        try {
            $interval = new \DateInterval($iso);
            $hours = $interval->h;
            $minutes = $interval->i;
            $seconds = $interval->s;
            return $hours > 0
                ? sprintf('%d:%02d:%02d', $hours, $minutes, $seconds)
                : sprintf('%d:%02d', $minutes, $seconds);
        } catch (\Exception $e) {
            return '0:00';
        }
    }

    public function replyToComment(SocialAccount $account, string $commentId, string $text): ?string
    {
        $accessToken = $this->getValidAccessToken($account);

        if (!$accessToken) {
            return null;
        }

        try {
            $parentId = explode('.', $commentId)[0];

            $response = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->post("{$this->baseUrl}/comments?part=snippet", [
                    'snippet' => [
                        'parentId'     => $parentId,
                        'textOriginal' => $text,
                    ],
                ]);

            if (!$response->successful()) {
                Log::error('Failed to reply to YouTube comment', [
                    'status' => $response->status(),
                    'body'   => $response->json(),
                ]);
                return null;
            }

            return $response->json('id');
        } catch (\Exception $e) {
            Log::error('Error replying to YouTube comment', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Get comprehensive channel analytics from YouTube Analytics API
     */
    public function getChannelAnalytics(SocialAccount $account, int $days = 30, ?string $videoId = null): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['error' => 'No valid access token', 'data' => []];
        }

        try {
            $params = [
                'ids'        => 'channel==MINE',
                'metrics'    => 'views,estimatedMinutesWatched,averageViewDuration,averageViewPercentage,likes,comments,shares,subscribersGained,subscribersLost',
                'dimensions' => 'day',
                'startDate'  => now()->subDays($days)->format('Y-m-d'),
                'endDate'    => now()->format('Y-m-d'),
                'sort'       => 'day',
            ];

            if ($videoId) {
                $params['filters'] = 'video==' . $videoId;
            }

            $response = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get('https://youtubeanalytics.googleapis.com/v2/reports', $params);

            if (!$response->successful()) {
                $error = $response->json();
                Log::error('Failed to fetch channel analytics', [
                    'status' => $response->status(),
                    'body'   => $error,
                ]);
                return ['error' => $error['error']['message'] ?? 'Failed to fetch analytics', 'data' => []];
            }

            $rows = $response->json('rows', []);
            $formatted = [];
            foreach ($rows as $row) {
                $date = $row[0];
                $formatted[$date] = [
                    'date'                    => $date,
                    'views'                   => (int) ($row[1] ?? 0),
                    'estimated_minutes_watched' => (float) ($row[2] ?? 0),
                    'average_view_duration_seconds' => (float) ($row[3] ?? 0),
                    'average_view_percentage' => (float) ($row[4] ?? 0),
                    'likes'                   => (int) ($row[5] ?? 0),
                    'comments'                => (int) ($row[6] ?? 0),
                    'shares'                  => (int) ($row[7] ?? 0),
                    'subscribers_gained'      => (int) ($row[8] ?? 0),
                    'subscribers_lost'        => (int) ($row[9] ?? 0),
                ];
            }

            return ['error' => null, 'data' => $formatted];
        } catch (\Exception $e) {
            Log::error('Error fetching channel analytics', ['error' => $e->getMessage()]);
            return ['error' => $e->getMessage(), 'data' => []];
        }
    }

    /**
     * Get audience retention for a specific video
     */
    public function getVideoRetention(SocialAccount $account, string $videoId): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['error' => 'No valid access token', 'data' => []];
        }

        try {
            $response = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get('https://youtubeanalytics.googleapis.com/v2/reports', [
                    'ids'        => 'channel==MINE',
                    'metrics'    => 'audienceWatchRatio',
                    'dimensions' => 'elapsedVideoTimeRatio',
                    'filters'    => 'video==' . $videoId,
                ]);

            if (!$response->successful()) {
                $error = $response->json();
                if ($response->status() === 403 || ($error['error']['code'] ?? 0) === 403) {
                    return ['error' => 'Retention data requires channel owner access', 'data' => [], 'not_available' => true];
                }
                Log::error('Failed to fetch video retention', [
                    'status' => $response->status(),
                    'body'   => $error,
                ]);
                return ['error' => $error['error']['message'] ?? 'Failed to fetch retention', 'data' => []];
            }

            $rows = $response->json('rows', []);
            $formatted = [];
            foreach ($rows as $row) {
                $formatted[] = [
                    'elapsed_ratio' => (float) ($row[0] ?? 0),
                    'watch_ratio'   => (float) ($row[1] ?? 0),
                ];
            }

            return ['error' => null, 'data' => $formatted];
        } catch (\Exception $e) {
            Log::error('Error fetching video retention', ['error' => $e->getMessage()]);
            return ['error' => $e->getMessage(), 'data' => []];
        }
    }

    /**
     * Get traffic sources for channel or video
     */
    public function getTrafficSources(SocialAccount $account, int $days = 30, ?string $videoId = null): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['error' => 'No valid access token', 'data' => []];
        }

        try {
            $params = [
                'ids'        => 'channel==MINE',
                'metrics'    => 'views,estimatedMinutesWatched,averageViewDuration',
                'dimensions' => 'insightTrafficSourceType',
                'startDate'  => now()->subDays($days)->format('Y-m-d'),
                'endDate'    => now()->format('Y-m-d'),
                'sort'       => '-views',
            ];

            if ($videoId) {
                $params['filters'] = 'video==' . $videoId;
            }

            $response = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get('https://youtubeanalytics.googleapis.com/v2/reports', $params);

            if (!$response->successful()) {
                $error = $response->json();
                Log::error('Failed to fetch traffic sources', [
                    'status' => $response->status(),
                    'body'   => $error,
                ]);
                return ['error' => $error['error']['message'] ?? 'Failed to fetch traffic sources', 'data' => []];
            }

            $rows = $response->json('rows', []);
            $formatted = [];
            foreach ($rows as $row) {
                $formatted[] = [
                    'traffic_source_type' => $row[0] ?? '',
                    'views'               => (int) ($row[1] ?? 0),
                    'estimated_minutes_watched' => (float) ($row[2] ?? 0),
                    'average_view_duration_seconds' => (float) ($row[3] ?? 0),
                ];
            }

            // If video specified, also get search terms detail
            $detail = [];
            if ($videoId) {
                $detail = $this->getTrafficSourceDetail($account, $videoId, $days);
            }

            return ['error' => null, 'data' => $formatted, 'detail' => $detail];
        } catch (\Exception $e) {
            Log::error('Error fetching traffic sources', ['error' => $e->getMessage()]);
            return ['error' => $e->getMessage(), 'data' => []];
        }
    }

    /**
     * Get traffic source detail (search terms, external URLs)
     */
    protected function getTrafficSourceDetail(SocialAccount $account, string $videoId, int $days): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return [];
        }

        try {
            $response = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get('https://youtubeanalytics.googleapis.com/v2/reports', [
                    'ids'        => 'channel==MINE',
                    'metrics'    => 'views',
                    'dimensions' => 'insightTrafficSourceDetail',
                    'filters'    => 'video==' . $videoId . ';insightTrafficSourceType==EXT_URL',
                    'startDate'  => now()->subDays($days)->format('Y-m-d'),
                    'endDate'    => now()->format('Y-m-d'),
                    'sort'       => '-views',
                    'maxResults' => 50,
                ]);

            if (!$response->successful()) {
                return [];
            }

            $rows = $response->json('rows', []);
            $detail = [];
            foreach ($rows as $row) {
                $detail[] = [
                    'source_detail' => $row[0] ?? '',
                    'views'         => (int) ($row[1] ?? 0),
                ];
            }
            return $detail;
        } catch (\Exception $e) {
            Log::error('Error fetching traffic source detail', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Get audience demographics (country, age, gender, device, OS, subscribed status)
     */
    public function getAudienceDemographics(SocialAccount $account, int $days = 30, ?string $videoId = null): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['error' => 'No valid access token', 'data' => []];
        }

        $dimensions = [
            'country'          => 'Country',
            'ageGroup'         => 'Age Group',
            'gender'           => 'Gender',
            'deviceType'       => 'Device Type',
            'operatingSystem'  => 'Operating System',
            'subscribedStatus' => 'Subscribed Status',
        ];

        $results = ['error' => null, 'data' => []];

        foreach ($dimensions as $dimensionKey => $dimensionLabel) {
            try {
                $params = [
                    'ids'        => 'channel==MINE',
                    'metrics'    => 'views,averageViewDuration,averageViewPercentage,subscribersGained',
                    'dimensions' => $dimensionKey,
                    'startDate'  => now()->subDays($days)->format('Y-m-d'),
                    'endDate'    => now()->format('Y-m-d'),
                    'sort'       => '-views',
                ];

                if ($videoId) {
                    $params['filters'] = 'video==' . $videoId;
                }

                $response = Http::withOptions(['verify' => false])
                    ->withToken($accessToken)
                    ->get('https://youtubeanalytics.googleapis.com/v2/reports', $params);

                if (!$response->successful()) {
                    $results['data'][$dimensionKey] = [
                        'label' => $dimensionLabel,
                        'error' => 'Not available',
                        'items' => [],
                    ];
                    continue;
                }

                $rows = $response->json('rows', []);
                $items = [];
                foreach ($rows as $row) {
                    $items[] = [
                        'dimension_value' => $row[0] ?? '',
                        'views'           => (int) ($row[1] ?? 0),
                        'average_view_duration_seconds' => (float) ($row[2] ?? 0),
                        'average_view_percentage' => (float) ($row[3] ?? 0),
                        'subscribers_gained' => (int) ($row[4] ?? 0),
                    ];
                }

                $results['data'][$dimensionKey] = [
                    'label' => $dimensionLabel,
                    'error' => null,
                    'items' => $items,
                ];
            } catch (\Exception $e) {
                $results['data'][$dimensionKey] = [
                    'label' => $dimensionLabel,
                    'error' => 'Not available',
                    'items' => [],
                ];
            }
        }

        return $results;
    }

    /**
     * Get all channels for the authenticated user (for channel switcher)
     */
    public function getUserChannels(SocialAccount $account): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['error' => 'No valid access token', 'channels' => []];
        }

        try {
            $response = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get("{$this->baseUrl}/channels", [
                    'part'       => 'snippet,contentDetails,statistics,brandingSettings,status',
                    'mine'       => 'true',
                    'maxResults' => 50,
                ]);

            if (!$response->successful()) {
                $error = $response->json();
                Log::error('Failed to fetch user channels', [
                    'status' => $response->status(),
                    'body'   => $error,
                ]);
                return ['error' => $error['error']['message'] ?? 'Failed to fetch channels', 'channels' => []];
            }

            $channels = collect($response->json('items', []))->map(function ($channel) {
                return [
                    'id'                    => $channel['id'] ?? '',
                    'title'                 => $channel['snippet']['title'] ?? '',
                    'handle'                => $channel['snippet']['customUrl'] ?? null,
                    'description'           => $channel['snippet']['description'] ?? '',
                    'thumbnail_url'         => $channel['snippet']['thumbnails']['high']['url'] ?? $channel['snippet']['thumbnails']['default']['url'] ?? '',
                    'banner_url'            => $channel['brandingSettings']['image']['bannerExternalUrl'] ?? null,
                    'subscriber_count'      => (int) ($channel['statistics']['subscriberCount'] ?? 0),
                    'view_count'            => (int) ($channel['statistics']['viewCount'] ?? 0),
                    'video_count'           => (int) ($channel['statistics']['videoCount'] ?? 0),
                    'subscriber_count_hidden' => (bool) ($channel['statistics']['hiddenSubscriberCount'] ?? false),
                    'country'               => $channel['snippet']['country'] ?? null,
                    'published_at'          => $channel['snippet']['publishedAt'] ?? null,
                    'privacy_status'        => $channel['status']['privacyStatus'] ?? 'public',
                    'is_linked'             => !empty($channel['contentOwnerDetails'] ?? null),
                ];
            })->values()->toArray();

            return ['error' => null, 'channels' => $channels];
        } catch (\Exception $e) {
            Log::error('Error fetching user channels', ['error' => $e->getMessage()]);
            return ['error' => $e->getMessage(), 'channels' => []];
        }
    }

    /**
     * Get playlists for a channel
     */
    public function getPlaylists(SocialAccount $account, string $channelId, int $maxResults = 50): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['error' => 'No valid access token', 'playlists' => []];
        }

        try {
            $response = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get("{$this->baseUrl}/playlists", [
                    'part'       => 'snippet,contentDetails,status',
                    'channelId'  => $channelId,
                    'maxResults' => $maxResults,
                ]);

            if (!$response->successful()) {
                $error = $response->json();
                Log::error('Failed to fetch playlists', [
                    'status' => $response->status(),
                    'body'   => $error,
                ]);
                return ['error' => $error['error']['message'] ?? 'Failed to fetch playlists', 'playlists' => []];
            }

            $playlists = collect($response->json('items', []))->map(function ($playlist) {
                return [
                    'id'                  => $playlist['id'] ?? '',
                    'title'               => $playlist['snippet']['title'] ?? '',
                    'description'         => $playlist['snippet']['description'] ?? '',
                    'thumbnail_url'       => $playlist['snippet']['thumbnails']['high']['url'] ?? $playlist['snippet']['thumbnails']['default']['url'] ?? '',
                    'item_count'          => (int) ($playlist['contentDetails']['itemCount'] ?? 0),
                    'privacy_status'      => $playlist['status']['privacyStatus'] ?? 'private',
                    'published_at'        => $playlist['snippet']['publishedAt'] ?? null,
                ];
            })->values()->toArray();

            return ['error' => null, 'playlists' => $playlists];
        } catch (\Exception $e) {
            Log::error('Error fetching playlists', ['error' => $e->getMessage()]);
            return ['error' => $e->getMessage(), 'playlists' => []];
        }
    }

    /**
     * Get playlist items (videos in a playlist)
     */
    public function getPlaylistItems(SocialAccount $account, string $playlistId, int $maxResults = 50): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['error' => 'No valid access token', 'items' => []];
        }

        try {
            $response = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get("{$this->baseUrl}/playlistItems", [
                    'part'       => 'snippet,contentDetails',
                    'playlistId' => $playlistId,
                    'maxResults' => $maxResults,
                ]);

            if (!$response->successful()) {
                $error = $response->json();
                Log::error('Failed to fetch playlist items', [
                    'status' => $response->status(),
                    'body'   => $error,
                ]);
                return ['error' => $error['error']['message'] ?? 'Failed to fetch playlist items', 'items' => []];
            }

            $items = collect($response->json('items', []))->map(function ($item) {
                return [
                    'id'            => $item['id'] ?? '',
                    'video_id'      => $item['contentDetails']['videoId'] ?? '',
                    'title'         => $item['snippet']['title'] ?? '',
                    'description'   => $item['snippet']['description'] ?? '',
                    'thumbnail_url' => $item['snippet']['thumbnails']['high']['url'] ?? $item['snippet']['thumbnails']['default']['url'] ?? '',
                    'position'      => (int) ($item['snippet']['position'] ?? 0),
                    'published_at'  => $item['contentDetails']['videoPublishedAt'] ?? null,
                ];
            })->values()->toArray();

            return ['error' => null, 'items' => $items];
        } catch (\Exception $e) {
            Log::error('Error fetching playlist items', ['error' => $e->getMessage()]);
            return ['error' => $e->getMessage(), 'items' => []];
        }
    }

    /**
     * Create a playlist.
     */
    public function createPlaylist(SocialAccount $account, string $title, string $description = '', string $privacy = 'private'): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['success' => false, 'error' => 'No valid access token'];
        }

        try {
            $res = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->post("{$this->baseUrl}/playlists?part=snippet,status", [
                    'snippet' => ['title' => $title, 'description' => $description],
                    'status'  => ['privacyStatus' => $privacy],
                ]);

            if (!$res->successful()) {
                return ['success' => false, 'error' => $res->json('error.message') ?? 'Failed to create playlist'];
            }

            return ['success' => true, 'id' => $res->json('id')];
        } catch (\Exception $e) {
            Log::error('Error creating playlist', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Update a playlist (title/description/privacy).
     */
    public function updatePlaylist(SocialAccount $account, string $playlistId, string $title, string $description = '', string $privacy = 'private'): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['success' => false, 'error' => 'No valid access token'];
        }

        try {
            $res = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->put("{$this->baseUrl}/playlists?part=snippet,status", [
                    'id'      => $playlistId,
                    'snippet' => ['title' => $title, 'description' => $description],
                    'status'  => ['privacyStatus' => $privacy],
                ]);

            if (!$res->successful()) {
                return ['success' => false, 'error' => $res->json('error.message') ?? 'Failed to update playlist'];
            }

            return ['success' => true];
        } catch (\Exception $e) {
            Log::error('Error updating playlist', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Delete a playlist.
     */
    public function deletePlaylist(SocialAccount $account, string $playlistId): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['success' => false, 'error' => 'No valid access token'];
        }

        try {
            $res = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->delete("{$this->baseUrl}/playlists", ['id' => $playlistId]);

            if (!$res->successful()) {
                return ['success' => false, 'error' => $res->json('error.message') ?? 'Failed to delete playlist'];
            }

            return ['success' => true];
        } catch (\Exception $e) {
            Log::error('Error deleting playlist', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Add a video to a playlist.
     */
    public function addVideoToPlaylist(SocialAccount $account, string $playlistId, string $videoId): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['success' => false, 'error' => 'No valid access token'];
        }

        try {
            $res = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->post("{$this->baseUrl}/playlistItems?part=snippet", [
                    'snippet' => [
                        'playlistId' => $playlistId,
                        'resourceId' => ['kind' => 'youtube#video', 'videoId' => $videoId],
                    ],
                ]);

            if (!$res->successful()) {
                return ['success' => false, 'error' => $res->json('error.message') ?? 'Failed to add video'];
            }

            return ['success' => true, 'id' => $res->json('id')];
        } catch (\Exception $e) {
            Log::error('Error adding video to playlist', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Remove a video from a playlist (resolves the playlist item id first).
     */
    public function removeVideoFromPlaylist(SocialAccount $account, string $playlistId, string $videoId): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['success' => false, 'error' => 'No valid access token'];
        }

        try {
            $items = $this->getPlaylistItems($account, $playlistId, 50);
            $match = collect($items['items'] ?? [])->firstWhere('video_id', $videoId);
            if (!$match || empty($match['id'])) {
                return ['success' => false, 'error' => 'Video not found in this playlist'];
            }

            $res = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->delete("{$this->baseUrl}/playlistItems", ['id' => $match['id']]);

            if (!$res->successful()) {
                return ['success' => false, 'error' => $res->json('error.message') ?? 'Failed to remove video'];
            }

            return ['success' => true];
        } catch (\Exception $e) {
            Log::error('Error removing video from playlist', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Upload a caption track (multipart/related). High quota: ~400 units per call.
     */
    public function insertCaption(SocialAccount $account, string $videoId, string $language, string $name, string $content): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['success' => false, 'error' => 'No valid access token'];
        }

        try {
            $boundary = '----ReelSetu' . bin2hex(random_bytes(8));
            $metadata = json_encode([
                'snippet' => [
                    'videoId'  => $videoId,
                    'language' => $language,
                    'name'     => $name,
                    'isDraft'  => false,
                ],
            ]);

            $body = "--{$boundary}\r\n"
                . "Content-Type: application/json; charset=UTF-8\r\n\r\n"
                . $metadata . "\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: application/octet-stream\r\n\r\n"
                . $content . "\r\n"
                . "--{$boundary}--";

            $res = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->withBody($body, 'multipart/related; boundary=' . $boundary)
                ->post('https://www.googleapis.com/upload/youtube/v3/captions?part=snippet&uploadType=multipart');

            if (!$res->successful()) {
                return ['success' => false, 'error' => $res->json('error.message') ?? 'Failed to upload caption'];
            }

            return ['success' => true, 'id' => $res->json('id')];
        } catch (\Exception $e) {
            Log::error('Error uploading caption', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Delete a caption track.
     */
    public function deleteCaption(SocialAccount $account, string $captionId): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['success' => false, 'error' => 'No valid access token'];
        }

        try {
            $res = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->delete("{$this->baseUrl}/captions", ['id' => $captionId]);

            if (!$res->successful()) {
                return ['success' => false, 'error' => $res->json('error.message') ?? 'Failed to delete caption'];
            }

            return ['success' => true];
        } catch (\Exception $e) {
            Log::error('Error deleting caption', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Reorder a playlist item to a new position.
     */
    public function reorderPlaylistItem(SocialAccount $account, string $itemId, string $playlistId, string $videoId, int $position): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['success' => false, 'error' => 'No valid access token'];
        }

        try {
            $res = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->put("{$this->baseUrl}/playlistItems?part=snippet", [
                    'id' => $itemId,
                    'snippet' => [
                        'playlistId' => $playlistId,
                        'resourceId' => ['kind' => 'youtube#video', 'videoId' => $videoId],
                        'position' => $position,
                    ],
                ]);

            if (!$res->successful()) {
                return ['success' => false, 'error' => $res->json('error.message') ?? 'Failed to reorder item'];
            }

            return ['success' => true];
        } catch (\Exception $e) {
            Log::error('Error reordering playlist item', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Replace a caption track (multipart/related). High quota: ~450 units.
     */
    public function updateCaption(SocialAccount $account, string $captionId, string $videoId, string $language, string $name, string $content): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['success' => false, 'error' => 'No valid access token'];
        }

        try {
            $boundary = '----ReelSetu' . bin2hex(random_bytes(8));
            $metadata = json_encode([
                'id' => $captionId,
                'snippet' => [
                    'videoId'  => $videoId,
                    'language' => $language,
                    'name'     => $name,
                    'isDraft'  => false,
                ],
            ]);

            $body = "--{$boundary}\r\n"
                . "Content-Type: application/json; charset=UTF-8\r\n\r\n"
                . $metadata . "\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: application/octet-stream\r\n\r\n"
                . $content . "\r\n"
                . "--{$boundary}--";

            $res = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->withBody($body, 'multipart/related; boundary=' . $boundary)
                ->put('https://www.googleapis.com/upload/youtube/v3/captions?part=snippet&uploadType=multipart');

            if (!$res->successful()) {
                return ['success' => false, 'error' => $res->json('error.message') ?? 'Failed to update caption'];
            }

            return ['success' => true];
        } catch (\Exception $e) {
            Log::error('Error updating caption', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * List live broadcasts (status + times). Does not invent concurrent viewers.
     */
    public function getLiveBroadcasts(SocialAccount $account, int $maxResults = 25): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['error' => 'No valid access token', 'broadcasts' => []];
        }

        try {
            $res = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get("{$this->baseUrl}/liveBroadcasts", [
                    'part' => 'snippet,status,contentDetails',
                    'broadcastType' => 'all',
                    'mine' => 'true',
                    'maxResults' => $maxResults,
                ]);

            if (!$res->successful()) {
                return ['error' => $res->json('error.message') ?? 'Failed to fetch live broadcasts', 'broadcasts' => []];
            }

            $broadcasts = collect($res->json('items', []))->map(function ($b) {
                return [
                    'id' => $b['id'] ?? '',
                    'title' => $b['snippet']['title'] ?? '',
                    'description' => $b['snippet']['description'] ?? '',
                    'thumbnail_url' => $b['snippet']['thumbnails']['medium']['url'] ?? $b['snippet']['thumbnails']['default']['url'] ?? '',
                    'lifecycle_status' => $b['status']['lifeCycleStatus'] ?? '',
                    'privacy_status' => $b['status']['privacyStatus'] ?? '',
                    'scheduled_start' => $b['snippet']['scheduledStartTime'] ?? null,
                    'actual_start' => $b['snippet']['actualStartTime'] ?? null,
                    'actual_end' => $b['snippet']['actualEndTime'] ?? null,
                    'watch_url' => isset($b['id']) ? 'https://www.youtube.com/watch?v=' . $b['id'] : '',
                    'live_chat_id' => $b['snippet']['liveChatId'] ?? null,
                ];
            })->values()->toArray();

            return ['error' => null, 'broadcasts' => $broadcasts];
        } catch (\Exception $e) {
            Log::error('Error fetching live broadcasts', ['error' => $e->getMessage()]);
            return ['error' => $e->getMessage(), 'broadcasts' => []];
        }
    }

    /**
     * Channel settings exposed by the API (read-only display).
     */
    public function getChannelSettings(SocialAccount $account): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['error' => 'No valid access token', 'settings' => null];
        }

        try {
            $res = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get("{$this->baseUrl}/channels", [
                    'part' => 'snippet,brandingSettings,contentDetails,status',
                    'mine' => 'true',
                ]);

            if (!$res->successful()) {
                return ['error' => $res->json('error.message') ?? 'Failed to fetch settings', 'settings' => null];
            }

            $ch = $res->json('items.0');
            if (!$ch) {
                return ['error' => 'No channel found', 'settings' => null];
            }

            return [
                'error' => null,
                'settings' => [
                    'id' => $ch['id'] ?? '',
                    'title' => $ch['snippet']['title'] ?? '',
                    'description' => $ch['snippet']['description'] ?? '',
                    'custom_url' => $ch['snippet']['customUrl'] ?? '',
                    'country' => $ch['snippet']['country'] ?? '',
                    'default_language' => $ch['snippet']['defaultLanguage'] ?? '',
                    'keywords' => $ch['brandingSettings']['channel']['keywords'] ?? '',
                    'banner_url' => $ch['brandingSettings']['image']['bannerExternalUrl'] ?? '',
                    'privacy_status' => $ch['status']['privacyStatus'] ?? '',
                    'made_for_kids' => $ch['status']['madeForKids'] ?? null,
                ],
            ];
        } catch (\Exception $e) {
            Log::error('Error fetching channel settings', ['error' => $e->getMessage()]);
            return ['error' => $e->getMessage(), 'settings' => null];
        }
    }

    /**
     * Update channel keywords (brandingSettings). Low-risk editable field via API.
     */
    public function updateChannelKeywords(SocialAccount $account, string $channelId, string $keywords): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['success' => false, 'error' => 'No valid access token'];
        }

        try {
            $res = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->put("{$this->baseUrl}/channels?part=brandingSettings", [
                    'id' => $channelId,
                    'brandingSettings' => [
                        'channel' => ['keywords' => $keywords],
                    ],
                ]);

            if (!$res->successful()) {
                return ['success' => false, 'error' => $res->json('error.message') ?? 'Failed to update settings'];
            }

            return ['success' => true];
        } catch (\Exception $e) {
            Log::error('Error updating channel keywords', ['error' => $e->getMessage()]);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Fetch live chat messages for a live chat id (only when a broadcast is live).
     */
    public function getLiveChatMessages(SocialAccount $account, string $liveChatId, ?string $pageToken = null): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['error' => 'No valid access token', 'items' => []];
        }

        try {
            $params = [
                'part' => 'snippet,authorDetails',
                'liveChatId' => $liveChatId,
                'maxResults' => 200,
            ];
            if ($pageToken) {
                $params['pageToken'] = $pageToken;
            }

            $res = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get("{$this->baseUrl}/liveChat/messages", $params);

            if (!$res->successful()) {
                return ['error' => $res->json('error.message') ?? 'Failed to fetch live chat', 'items' => []];
            }

            $items = collect($res->json('items', []))->map(function ($m) {
                $sn = $m['snippet'] ?? [];
                $au = $m['authorDetails'] ?? [];
                return [
                    'author' => $au['displayName'] ?? 'Viewer',
                    'avatar' => $au['profileImageUrl'] ?? null,
                    'message' => $sn['displayMessage'] ?? '',
                    'published_at' => $sn['publishedAt'] ?? null,
                ];
            })->values()->toArray();

            return [
                'error' => null,
                'items' => $items,
                'offline_at' => $res->json('offlineAt'),
                'next_page_token' => $res->json('nextPageToken'),
            ];
        } catch (\Exception $e) {
            Log::error('Error fetching live chat', ['error' => $e->getMessage()]);
            return ['error' => $e->getMessage(), 'items' => []];
        }
    }

    /**
     * Get caption tracks for a video
     */
    public function getCaptions(SocialAccount $account, string $videoId): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['error' => 'No valid access token', 'captions' => []];
        }

        try {
            $response = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get("{$this->baseUrl}/captions", [
                    'part'       => 'snippet',
                    'videoId'    => $videoId,
                ]);

            if (!$response->successful()) {
                $error = $response->json();
                if ($response->status() === 403) {
                    return ['error' => 'Captions require channel owner access', 'captions' => [], 'not_available' => true];
                }
                Log::error('Failed to fetch captions', [
                    'status' => $response->status(),
                    'body'   => $error,
                ]);
                return ['error' => $error['error']['message'] ?? 'Failed to fetch captions', 'captions' => []];
            }

            $captions = collect($response->json('items', []))->map(function ($caption) {
                return [
                    'id'               => $caption['id'] ?? '',
                    'language'         => $caption['snippet']['language'] ?? '',
                    'name'             => $caption['snippet']['name'] ?? '',
                    'is_auto_synced'   => (bool) ($caption['snippet']['isAutoSynced'] ?? false),
                    'is_draft'         => (bool) ($caption['snippet']['isDraft'] ?? false),
                    'is_cc'            => (bool) ($caption['snippet']['isCC'] ?? false),
                    'is_large'         => (bool) ($caption['snippet']['isLarge'] ?? false),
                    'is_easy_reader'   => (bool) ($caption['snippet']['isEasyReader'] ?? false),
                    'is_audio_track'   => (bool) ($caption['snippet']['isAudioTrack'] ?? false),
                    'status'           => $caption['snippet']['status'] ?? '',
                    'last_updated'     => $caption['snippet']['lastUpdated'] ?? null,
                ];
            })->values()->toArray();

            return ['error' => null, 'captions' => $captions];
        } catch (\Exception $e) {
            Log::error('Error fetching captions', ['error' => $e->getMessage()]);
            return ['error' => $e->getMessage(), 'captions' => []];
        }
    }

    /**
     * Download caption track content
     */
    public function downloadCaption(SocialAccount $account, string $captionId, string $format = 'srt'): ?string
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return null;
        }

        try {
            $response = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get("{$this->baseUrl}/captions/{$captionId}", [
                    'tfmt' => $format, // srt, vtt, sbv
                ]);

            if (!$response->successful()) {
                Log::error('Failed to download caption', [
                    'status' => $response->status(),
                    'body'   => $response->json(),
                ]);
                return null;
            }

            return $response->body();
        } catch (\Exception $e) {
            Log::error('Error downloading caption', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Get revenue analytics (requires yt-analytics-monetary.readonly scope)
     */
    public function getRevenueAnalytics(SocialAccount $account, int $days = 30, ?string $videoId = null): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['error' => 'No valid access token', 'data' => []];
        }

        try {
            $params = [
                'ids'        => 'channel==MINE',
                'metrics'    => 'estimatedRevenue,estimatedAdRevenue,estimatedRedPartnerRevenue,monetizedPlaybacks,adImpressions,cpm',
                'dimensions' => 'day',
                'startDate'  => now()->subDays($days)->format('Y-m-d'),
                'endDate'    => now()->format('Y-m-d'),
                'sort'       => 'day',
            ];

            if ($videoId) {
                $params['filters'] = 'video==' . $videoId;
            }

            $response = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get('https://youtubeanalytics.googleapis.com/v2/reports', $params);

            if (!$response->successful()) {
                $error = $response->json();
                if ($response->status() === 403 || ($error['error']['code'] ?? 0) === 403) {
                    return [
                        'error' => 'Revenue data requires yt-analytics-monetary.readonly scope and monetized channel',
                        'data' => [],
                        'not_available' => true,
                        'missing_scope' => 'https://www.googleapis.com/auth/yt-analytics-monetary.readonly',
                    ];
                }
                Log::error('Failed to fetch revenue analytics', [
                    'status' => $response->status(),
                    'body'   => $error,
                ]);
                return ['error' => $error['error']['message'] ?? 'Failed to fetch revenue', 'data' => []];
            }

            $rows = $response->json('rows', []);
            $formatted = [];
            foreach ($rows as $row) {
                $date = $row[0];
                $formatted[$date] = [
                    'date'                      => $date,
                    'estimated_revenue_cents'   => (int) (($row[1] ?? 0) * 100),
                    'estimated_ad_revenue_cents' => (int) (($row[2] ?? 0) * 100),
                    'estimated_red_partner_revenue_cents' => (int) (($row[3] ?? 0) * 100),
                    'monetized_playbacks'       => (int) ($row[4] ?? 0),
                    'ad_impressions'            => (int) ($row[5] ?? 0),
                    'cpm_cents'                 => (int) (($row[6] ?? 0) * 100),
                ];
            }

            return ['error' => null, 'data' => $formatted];
        } catch (\Exception $e) {
            Log::error('Error fetching revenue analytics', ['error' => $e->getMessage()]);
            return ['error' => $e->getMessage(), 'data' => []];
        }
    }

    /**
     * Shorts vs long-form vs live breakdown via Analytics creatorContentType.
     */
    public function getContentTypeBreakdown(SocialAccount $account, int $days = 30): array
    {
        $accessToken = $this->getValidAccessToken($account);
        if (!$accessToken) {
            return ['error' => 'No valid access token', 'data' => []];
        }

        try {
            $response = Http::withOptions(['verify' => false])
                ->withToken($accessToken)
                ->get('https://youtubeanalytics.googleapis.com/v2/reports', [
                    'ids'        => 'channel==MINE',
                    'metrics'    => 'views,estimatedMinutesWatched,averageViewDuration,likes,comments,shares,subscribersGained',
                    'dimensions' => 'creatorContentType',
                    'startDate'  => now()->subDays($days)->format('Y-m-d'),
                    'endDate'    => now()->format('Y-m-d'),
                    'sort'       => '-views',
                ]);

            if (!$response->successful()) {
                $error = $response->json();
                $code = $response->status();
                $msg = $error['error']['message'] ?? 'Failed to fetch content type breakdown';
                Log::warning('Content type breakdown unavailable', ['status' => $code, 'body' => $error]);
                return [
                    'error' => $msg,
                    'data' => [],
                    'not_available' => true,
                ];
            }

            $rows = $response->json('rows', []);
            $data = [];
            foreach ($rows as $row) {
                $data[] = [
                    'content_type' => $row[0] ?? 'UNKNOWN',
                    'views' => (int) ($row[1] ?? 0),
                    'watch_time' => (float) ($row[2] ?? 0),
                    'avg_duration' => (float) ($row[3] ?? 0),
                    'likes' => (int) ($row[4] ?? 0),
                    'comments' => (int) ($row[5] ?? 0),
                    'shares' => (int) ($row[6] ?? 0),
                    'subscribers_gained' => (int) ($row[7] ?? 0),
                ];
            }

            return ['error' => null, 'data' => $data];
        } catch (\Exception $e) {
            Log::error('Error fetching content type breakdown', ['error' => $e->getMessage()]);
            return ['error' => $e->getMessage(), 'data' => []];
        }
    }

    /**
     * Check if account has specific scope
     */
    public function hasScope(SocialAccount $account, string $scope): bool
    {
        $permissions = $account->getPermissions();
        return in_array($scope, $permissions);
    }

    /**
     * Get missing scopes for advanced features
     */
    public function getMissingScopes(SocialAccount $account): array
    {
        $required = [
            'yt_analytics_monetary' => 'https://www.googleapis.com/auth/yt-analytics-monetary.readonly',
            'youtube_force_ssl'     => 'https://www.googleapis.com/auth/youtube.force-ssl',
        ];

        $missing = [];
        foreach ($required as $key => $scope) {
            if (!$this->hasScope($account, $scope)) {
                $missing[$key] = $scope;
            }
        }
        return $missing;
    }

}
