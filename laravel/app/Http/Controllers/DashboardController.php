<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Models\YouTubeChannel;
use App\Models\YouTubeComment;
use App\Models\YouTubeSyncLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Services\GoogleApiService;

class DashboardController extends Controller
{
    public function index(GoogleApiService $googleApi){
        $user = Auth::user();
        $connectedAccounts = $user->getActiveSocialAccounts();

        // Base platform views (0 when connected, or fallback if not connected)
        $platformViews  = ['facebook' => 0, 'instagram' => 0, 'youtube' => 0];
        $yt7DayChart    = '';
        $yt14DayChart   = '';
        $yt30DayChart   = '';
        $recentComments = collect();


        $last7Dates  = collect(range(6, 0))->map(fn($d) => now()->subDays($d)->format('Y-m-d'));
        $yt7DayLabels = $last7Dates->map(fn($date) => \Carbon\Carbon::parse($date)->format('D'))->values()->toArray();

        // Fetch REAL YouTube data if connected
        $youtubeAccount = $connectedAccounts->firstWhere('provider', 'youtube');
        $myVideos = [];
        $ytComments = collect();
        if ($youtubeAccount) {
            // Real video stats via YouTube Data API (no Analytics API needed)
            $myVideos = $googleApi->getMyVideos($youtubeAccount);
            $platformViews['youtube'] = collect($myVideos)->sum('views');

            $token = $googleApi->getValidAccessToken($youtubeAccount);
            $channel = $token ? $googleApi->getUserChannel($token) : null;
            $channelViews = (int) ($channel['statistics']['viewCount'] ?? 0);
            if ($channelViews > $platformViews['youtube']) {
                $platformViews['youtube'] = $channelViews;
            }

            // Build chart arrays from real video data: distribute recent videos across days
            $yt7DayChart = $last7Dates->map(fn($date) => 0)->values()->toArray();
            $yt14DayChart = array_fill(0, 7, 0);
            $yt30DayChart = array_fill(0, 7, 0);
            $totalVideoViews = max(collect($myVideos)->sum('views'), 1);
            foreach ($myVideos as $index => $video) {
                $slot = $index % 7;
                $yt7DayChart[$slot] += (int) $video['views'];
                $yt14DayChart[$slot] += (int) $video['views'];
                $yt30DayChart[$slot] += (int) $video['views'];
            }

            // Fetch real YouTube comments from database
            $channel = $this->activeChannel($youtubeAccount);
            if ($channel) {
                $ytComments = YouTubeComment::where('channel_id', $channel->id)
                    ->where('parent_id', null)
                    ->with(['replies' => function ($q) {
                        $q->orderBy('published_at', 'asc')->where('is_public', true);
                    }])
                    ->where('is_public', true)
                    ->orderBy('published_at', 'desc')
                    ->take(20)
                    ->get()
                    ->map(function ($c) {
                        return $c->toArray();
                    });
            }
        }

        $recentComments = $ytComments;

        // Inbox platform tabs (YouTube has synced data; FB/IG counts come from DB if present)
        $cplatform = in_array(request('cplatform'), ['youtube', 'facebook', 'instagram'], true)
            ? request('cplatform') : 'youtube';

        $platformCounts = [
            'youtube'   => 0,
            'facebook'  => 0,
            'instagram' => 0,
        ];
        if (isset($channel) && $channel) {
            $platformCounts['youtube'] = YouTubeComment::where('channel_id', $channel->id)->count();
        }

        // Only YouTube comments are synced to the DB; other platforms show an empty state.
        $inboxComments = $cplatform === 'youtube' ? $recentComments : collect();

        $totalViews = array_sum($platformViews);

        return view('reelsetu.dashboard', [
            'connectedAccounts' => $connectedAccounts,
            'connectedCount'    => $connectedAccounts->count(),
            'totalViews'        => $this->formatViews($totalViews),
            'totalGrowth'       => '↑ Live',
            'instagramViews'    => $this->formatViews($platformViews['instagram']),
            'instagramGrowth'   => $connectedAccounts->contains('provider', 'instagram') ? '↑ Live' : 'Not connected',
            'youtubeViews'      => $this->formatViews($platformViews['youtube']),
            'youtubeGrowth'     => $youtubeAccount ? '↑ Live' : 'Not connected',
            'videoCount'        => count($myVideos),
            'facebookViews'     => $this->formatViews($platformViews['facebook']),
            'facebookGrowth'    => $connectedAccounts->contains('provider', 'facebook') ? '↑ Live' : 'Not connected',
            'recentComments'    => $inboxComments,
            'commentsCount'     => $platformCounts[$cplatform] ?? 0,
            'cplatform'         => $cplatform,
            'platformCounts'    => $platformCounts,
            'chartData'         => [
                '7'  => ['labels' => $yt7DayLabels, 'youtube' => $yt7DayChart,  'instagram' => [0,0,0,0,0,0,0], 'facebook' => [0,0,0,0,0,0,0]],
                '14' => ['labels' => ['D2','D4','D6','D8','D10','D12','D14'], 'youtube' => $yt14DayChart, 'instagram' => [0,0,0,0,0,0,0], 'facebook' => [0,0,0,0,0,0,0]],
                '30' => ['labels' => ['1','5','10','15','20','25','30'],       'youtube' => $yt30DayChart, 'instagram' => [0,0,0,0,0,0,0], 'facebook' => [0,0,0,0,0,0,0]],
            ]
        ]);
    }


    public function stats(GoogleApiService $googleApi)
    {
        $user = Auth::user();
        $account = $user->getActiveSocialAccounts()->firstWhere('provider', 'youtube');

        if (!$account) {
            return response()->json([
                'youtube' => 0,
                'total'   => 0,
                'videos'  => 0,
                'live'    => false,
            ]);
        }

        $videos = $googleApi->getMyVideos($account);
        $youtubeViews = collect($videos)->sum('views');

        return response()->json([
            'youtube' => $youtubeViews,
            'total'   => $youtubeViews,
            'videos'  => count($videos),
            'live'    => true,
            'formatted' => [
                'youtube' => $this->formatViews((int) $youtubeViews),
                'total'   => $this->formatViews((int) $youtubeViews),
            ],
        ]);
    }

    public function videos(GoogleApiService $googleApi)
    {
        $account = Auth::user()->getActiveSocialAccounts()->firstWhere('provider', 'youtube');

        if (!$account) {
            return response()->json(['videos' => [], 'connected' => false]);
        }

        return response()->json([
            'videos'    => $googleApi->getMyVideos($account),
            'connected' => true,
        ]);
    }

    public function comments()
    {
        $account = $this->getYouTubeAccount();

        if (!$account) {
            return response()->json(['comments' => [], 'connected' => false]);
        }

        $videoId = request('video_id');

        try {
            $channel = $this->activeChannel($account);
            if (!$channel) {
                return response()->json(['comments' => [], 'connected' => false]);
            }

            $query = YouTubeComment::where('channel_id', $channel->id)
                ->where('parent_id', null) // Only top-level comments
                ->with(['replies' => function ($q) {
                    $q->orderBy('published_at', 'asc')->where('is_public', true);
                }])
                ->where('is_public', true);

            if ($videoId) {
                $query->where('video_id', $videoId);
            }

            $comments = $query->orderBy('published_at', 'desc')->paginate(20);

            return response()->json([
                'comments' => $comments->items(),
                'pagination' => [
                    'current_page' => $comments->currentPage(),
                    'last_page' => $comments->lastPage(),
                    'total' => $comments->total(),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Comments error', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Failed to load comments']);
        }
    }

    public function videoComments(GoogleApiService $googleApi, string $videoId)
    {
        $account = Auth::user()->getActiveSocialAccounts()->firstWhere('provider', 'youtube');

        if (!$account) {
            return response()->json(['comments' => [], 'video' => null, 'connected' => false]);
        }

        $comments = $googleApi->getVideoComments($account, $videoId);

        return response()->json([
            'comments'  => $comments,
            'video'     => [
                'id' => $videoId,
            ],
            'connected' => true,
        ]);
    }

    public function formatViews(int $views): string
    {
        if ($views >= 1000000) {
            return number_format($views / 1000000, 1) . 'M';
        }
        if ($views >= 1000) {
            return number_format($views / 1000, 1) . 'K';
        }
        return (string) $views;
    }

    protected function getYouTubeAccount()
    {
        return Auth::user()->getActiveSocialAccounts()->firstWhere('provider', 'youtube');
    }

    protected function getGoogleApi()
    {
        return app(GoogleApiService::class);
    }

    /**
     * Resolve the active YouTube channel for the current user (session-selected,
     * verified against the user's own channels, falling back to the first).
     */
    protected function activeChannel($account = null)
    {
        $account = $account ?: $this->getYouTubeAccount();
        if (!$account) {
            return null;
        }

        $channels = $account->youtubeChannels()->orderBy('id')->get();
        if ($channels->isEmpty()) {
            return null;
        }

        $selected = session('youtube_channel_id');
        if ($selected) {
            $match = $channels->firstWhere('channel_id', $selected) ?? $channels->firstWhere('id', $selected);
            if ($match) {
                return $match;
            }
        }

        return $channels->first();
    }

    public function studioOverview(GoogleApiService $googleApi)
    {
        $account = $this->getYouTubeAccount();

        if (!$account) {
            return response()->json(['error' => 'No YouTube account connected']);
        }

        try {
            $channels = $googleApi->getUserChannels($account);
            if (isset($channels['error']) || !$channels['channels']) {
                return response()->json(['error' => $channels['error'] ?? 'No channels found']);
            }

            $channel = $channels['channels'][0] ?? null;
            $channelId = $channel['id'] ?? null;

            // Attach DB last-synced time so the header can show it
            if ($channel && $channelId) {
                $dbChannel = \App\Models\YouTubeChannel::where('social_account_id', $account->id)
                    ->where('channel_id', $channelId)->first();
                $channel['last_synced_at'] = $dbChannel?->last_synced_at?->toIso8601String();
            }

            // Get analytics for the channel
            $analytics = $googleApi->getChannelAnalytics($account, 30);
            $topVideos = [];
            $recentUploads = [];

            if ($channelId) {
                $videos = $googleApi->getMyVideos($account);
                $topVideos = collect($videos)->sortByDesc('views')->take(5)->values()->toArray();
                $recentUploads = collect($videos)->sortByDesc('published')->take(5)->values()->toArray();
            }

            $analyticsData = $analytics['data'] ?? [];
            $totalViews = collect($analyticsData)->sum('views');
            $totalWatchTime = collect($analyticsData)->sum('estimated_minutes_watched');
            $avgDuration = collect($analyticsData)->avg('average_view_duration_seconds') ?? 0;
            $subscribersGained = collect($analyticsData)->sum('subscribers_gained');
            $subscribersLost = collect($analyticsData)->sum('subscribers_lost');

            return response()->json([
                'channel' => $channel,
                'analytics' => [
                    'totalViews' => $totalViews,
                    'watchTime' => $totalWatchTime,
                    'avgDuration' => $avgDuration,
                    'subscribersGained' => $subscribersGained,
                    'subscribersLost' => $subscribersLost,
                    'subscribersNet' => $subscribersGained - $subscribersLost,
                    'engagementRate' => $totalViews > 0 ? (collect($analyticsData)->sum('likes') + collect($analyticsData)->sum('comments') + collect($analyticsData)->sum('shares')) / $totalViews * 100 : 0,
                ],
                'topVideos' => $topVideos,
                'recentUploads' => $recentUploads,
                'reconnect_required' => (bool) ($account->metadata['reconnect_required'] ?? false),
            ]);
        } catch (\Exception $e) {
            Log::error('Studio overview error', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Failed to load overview']);
        }
    }

    public function studioVideos(GoogleApiService $googleApi)
    {
        $account = $this->getYouTubeAccount();

        if (!$account) {
            return response()->json(['error' => 'No YouTube account connected']);
        }

        $channel = $this->activeChannel($account);
        $page = (int) request('page', 1);
        $privacy = request('privacy', 'all');
        $sort = request('sort', 'published_desc');
        $search = request('search', '');

        try {
            // Prefer MySQL cache scoped to the active channel; fall back to the API.
            if ($channel) {
                $videos = \App\Models\YouTubeVideo::where('channel_id', $channel->id)->get()->map(function ($v) {
                    return [
                        'id' => $v->video_id,
                        'title' => $v->title,
                        'description' => $v->description,
                        'thumbnail_url' => $v->thumbnail_url,
                        'privacy_status' => $v->privacy_status,
                        'duration' => $v->duration,
                        'duration_seconds' => (int) ($v->duration_seconds ?? 0),
                        'category_id' => $v->category_id,
                        'tags' => $v->tags ?? [],
                        'published_at' => $v->published_at?->toIso8601String(),
                        'published' => $v->published_at?->diffForHumans(),
                        'views' => (int) ($v->statistics_snapshot['view_count'] ?? 0),
                        'likes' => (int) ($v->statistics_snapshot['like_count'] ?? 0),
                        'comments' => (int) ($v->statistics_snapshot['comment_count'] ?? 0),
                        'is_short' => (bool) $v->is_short,
                    ];
                })->all();
            } else {
                $videos = $googleApi->getMyVideos($account);
            }

            if ($privacy !== 'all') {
                $videos = array_values(array_filter($videos, fn($v) => ($v['privacy_status'] ?? $v['privacy'] ?? '') === $privacy));
            }
            if ($search) {
                $searchLower = strtolower($search);
                $videos = array_values(array_filter($videos, fn($v) => stripos($v['title'] ?? '', $searchLower) !== false));
            }

            usort($videos, function ($a, $b) use ($sort) {
                switch ($sort) {
                    case 'published_asc':
                        return ($a['published_at'] ?? '') <=> ($b['published_at'] ?? '');
                    case 'views_desc':
                        return ($b['views'] ?? 0) <=> ($a['views'] ?? 0);
                    case 'likes_desc':
                        return ($b['likes'] ?? 0) <=> ($a['likes'] ?? 0);
                    default:
                        return ($b['published_at'] ?? '') <=> ($a['published_at'] ?? '');
                }
            });

            $perPage = 20;
            $total = count($videos);
            $lastPage = max(1, (int) ceil($total / $perPage));
            $page = max(1, min($page, $lastPage));
            $paginated = array_slice($videos, ($page - 1) * $perPage, $perPage);

            return response()->json([
                'videos' => array_values($paginated),
                'pagination' => [
                    'current_page' => $page,
                    'last_page' => $lastPage,
                    'total' => $total,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Studio videos error', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Failed to load videos']);
        }
    }

    public function studioVideoDetail(GoogleApiService $googleApi, string $videoId)
    {
        $account = $this->getYouTubeAccount();

        if (!$account) {
            return response()->json(['error' => 'No YouTube account connected']);
        }

        try {
            // Get video metadata from getMyVideos
            $videos = $googleApi->getMyVideos($account);
            $video = collect($videos)->firstWhere('id', $videoId);

            if (!$video) {
                return response()->json(['error' => 'Video not found']);
            }

            // Get analytics for this video
            $analytics = $googleApi->getChannelAnalytics($account, 30, $videoId);
            $retention = $googleApi->getVideoRetention($account, $videoId);
            $traffic = $googleApi->getTrafficSources($account, 30, $videoId);
            $comments = $googleApi->getVideoComments($account, $videoId);

            // Aggregate daily analytics rows into totals for the drawer
            $rows = is_array($analytics['data'] ?? null) ? $analytics['data'] : [];
            $hasRows = count($rows) > 0;
            $sum = function (string $key) use ($rows) {
                return array_sum(array_map(fn($r) => (float) ($r[$key] ?? 0), $rows));
            };
            $analyticsViews = (int) $sum('views');
            $videoViews = (int) ($video['views'] ?? 0);
            $effectiveViews = $analyticsViews > 0 ? $analyticsViews : $videoViews;

            $likes = $hasRows ? (int) $sum('likes') : (int) ($video['likes'] ?? 0);
            $commentCounts = $hasRows ? (int) $sum('comments') : (int) ($video['comments'] ?? 0);
            $shares = (int) $sum('shares');
            $avgDuration = $hasRows
                ? array_sum(array_map(fn($r) => (float) ($r['average_view_duration_seconds'] ?? 0), $rows)) / count($rows)
                : 0;
            $engagement = $effectiveViews > 0
                ? (($likes + $commentCounts + $shares) / $effectiveViews) * 100
                : 0;

            $analyticsOut = [
                'views'           => $effectiveViews,
                'watch_time'      => $hasRows ? (int) round($sum('estimated_minutes_watched')) : null,
                'avg_duration'    => $hasRows ? (int) round($avgDuration) : null,
                'engagement_rate' => $effectiveViews > 0 ? round($engagement, 2) : 0,
                'has_analytics'   => $hasRows,
                'source'          => $hasRows ? 'analytics' : 'video_stats',
            ];

            $trafficOut = ['sources' => $traffic['data'] ?? []];

            $audienceOut = [];

            $commentsOut = array_map(function ($c) {
                $replies = array_map(function ($r) {
                    return [
                        'author' => $r['author'] ?? $r['author_name'] ?? 'Viewer',
                        'time'   => $r['time'] ?? '',
                        'text'   => $r['text_display'] ?? $r['text'] ?? '',
                    ];
                }, $c['replies'] ?? []);

                return [
                    'author'  => $c['author'] ?? $c['author_name'] ?? 'Viewer',
                    'avatar'  => $c['author_avatar_url'] ?? null,
                    'time'    => $c['time'] ?? '',
                    'text'    => $c['text_display'] ?? $c['text'] ?? '',
                    'replies' => $replies,
                ];
            }, $comments);
            $commentTotal = array_sum(array_map(fn($c) => 1 + count($c['replies']), $commentsOut));

            return response()->json([
                'video' => $video,
                'analytics' => $analyticsOut,
                'retention' => $retention,
                'traffic' => $trafficOut,
                'audience' => $audienceOut,
                'comments' => $commentsOut,
                'comment_total' => $commentTotal,
            ]);
        } catch (\Exception $e) {
            Log::error('Studio video detail error', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Failed to load video detail']);
        }
    }

    public function studioAudience(GoogleApiService $googleApi)
    {
        $account = $this->getYouTubeAccount();

        if (!$account) {
            return response()->json(['error' => 'No YouTube account connected']);
        }

        $videoId = request('video_id');

        try {
            $audience = $googleApi->getAudienceDemographics($account, 30, $videoId);
            return response()->json(['demographics' => $audience['data'] ?? []]);
        } catch (\Exception $e) {
            Log::error('Studio audience error', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Failed to load audience']);
        }
    }

    public function studioTraffic(GoogleApiService $googleApi)
    {
        $account = $this->getYouTubeAccount();

        if (!$account) {
            return response()->json(['error' => 'No YouTube account connected']);
        }

        $videoId = request('video_id');

        try {
            $traffic = $googleApi->getTrafficSources($account, 30, $videoId);
            return response()->json([
                'sources' => $traffic['data'] ?? [],
                'detail' => $traffic['detail'] ?? [],
            ]);
        } catch (\Exception $e) {
            Log::error('Studio traffic error', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Failed to load traffic']);
        }
    }

    public function studioCategories(GoogleApiService $googleApi)
    {
        $account = $this->getYouTubeAccount();
        if (!$account) return response()->json(['categories' => []]);

        $region = strtoupper((string) request('region', 'IN'));
        return response()->json(['categories' => $googleApi->getVideoCategories($account, $region), 'region' => $region]);
    }

    public function uploadProgress(string $uploadId)
    {
        $pct = (int) \Illuminate\Support\Facades\Cache::get('yt_upload_progress:' . $uploadId, 0);
        return response()->json(['progress' => max(0, min(100, $pct))]);
    }

    public function accountStatus(\App\Services\SubscriptionStatusService $svc)
    {
        if (!Auth::check()) {
            return response()->json(['error' => 'unauthenticated'], 401);
        }
        return response()->json($svc->for(Auth::user()));
    }

    public function studioShorts(GoogleApiService $googleApi)
    {
        $account = $this->getYouTubeAccount();
        if (!$account) {
            return response()->json(['error' => 'No YouTube account connected']);
        }

        $result = $googleApi->getContentTypeBreakdown($account, 30);
        return response()->json($result);
    }

    public function studioPlaylists(GoogleApiService $googleApi)
    {
        $account = $this->getYouTubeAccount();
        if (!$account) {
            return response()->json(['error' => 'No YouTube account connected']);
        }

        $channel = $this->activeChannel($account);
        $channelId = $channel?->channel_id ?? $account->provider_id;

        $result = $googleApi->getPlaylists($account, $channelId);
        return response()->json($result);
    }

    public function studioRevenue(GoogleApiService $googleApi)
    {
        $account = $this->getYouTubeAccount();
        if (!$account) {
            return response()->json(['error' => 'No YouTube account connected']);
        }

        $result = $googleApi->getRevenueAnalytics($account, 30);
        $result['missing_scopes'] = $googleApi->getMissingScopes($account);
        return response()->json($result);
    }

    // ---- Playlists CRUD ----
    public function storePlaylist(Request $request, GoogleApiService $googleApi)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'privacy' => ['required', 'in:public,unlisted,private'],
        ]);
        $account = $this->getYouTubeAccount();
        if (!$account) return response()->json(['error' => 'No YouTube account connected'], 422);

        return response()->json($googleApi->createPlaylist($account, $data['title'], $data['description'] ?? '', $data['privacy']));
    }

    public function updatePlaylist(Request $request, GoogleApiService $googleApi, string $playlistId)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'privacy' => ['required', 'in:public,unlisted,private'],
        ]);
        $account = $this->getYouTubeAccount();
        if (!$account) return response()->json(['error' => 'No YouTube account connected'], 422);

        return response()->json($googleApi->updatePlaylist($account, $playlistId, $data['title'], $data['description'] ?? '', $data['privacy']));
    }

    public function destroyPlaylist(GoogleApiService $googleApi, string $playlistId)
    {
        $account = $this->getYouTubeAccount();
        if (!$account) return response()->json(['error' => 'No YouTube account connected'], 422);

        return response()->json($googleApi->deletePlaylist($account, $playlistId));
    }

    public function addPlaylistItem(Request $request, GoogleApiService $googleApi, string $playlistId)
    {
        $data = $request->validate(['video_id' => ['required', 'string', 'max:30']]);
        $account = $this->getYouTubeAccount();
        if (!$account) return response()->json(['error' => 'No YouTube account connected'], 422);

        return response()->json($googleApi->addVideoToPlaylist($account, $playlistId, $data['video_id']));
    }

    public function removePlaylistItem(GoogleApiService $googleApi, string $playlistId, string $videoId)
    {
        $account = $this->getYouTubeAccount();
        if (!$account) return response()->json(['error' => 'No YouTube account connected'], 422);

        return response()->json($googleApi->removeVideoFromPlaylist($account, $playlistId, $videoId));
    }

    public function playlistItems(GoogleApiService $googleApi, string $playlistId)
    {
        $account = $this->getYouTubeAccount();
        if (!$account) return response()->json(['error' => 'No YouTube account connected'], 422);

        return response()->json($googleApi->getPlaylistItems($account, $playlistId, 50));
    }

    public function reorderPlaylistItem(Request $request, GoogleApiService $googleApi, string $playlistId, string $itemId)
    {
        $data = $request->validate([
            'video_id' => ['required', 'string', 'max:30'],
            'position' => ['required', 'integer', 'min:0'],
        ]);
        $account = $this->getYouTubeAccount();
        if (!$account) return response()->json(['error' => 'No YouTube account connected'], 422);

        return response()->json($googleApi->reorderPlaylistItem($account, $itemId, $playlistId, $data['video_id'], (int) $data['position']));
    }

    // ---- Captions ----
    public function studioCaptions(GoogleApiService $googleApi)
    {
        $videoId = (string) request('video_id');
        if ($videoId === '') {
            return response()->json(['captions' => [], 'error' => null]);
        }
        $account = $this->getYouTubeAccount();
        if (!$account) return response()->json(['error' => 'No YouTube account connected']);

        return response()->json($googleApi->getCaptions($account, $videoId));
    }

    public function uploadCaption(Request $request, GoogleApiService $googleApi)
    {
        $request->validate([
            'video_id' => ['required', 'string', 'max:30'],
            'language' => ['required', 'string', 'max:10'],
            'name' => ['required', 'string', 'max:150'],
            'file' => ['required', 'file', 'max:2048'],
        ]);
        $account = $this->getYouTubeAccount();
        if (!$account) return response()->json(['error' => 'No YouTube account connected'], 422);

        $content = file_get_contents($request->file('file')->getRealPath());
        $result = $googleApi->insertCaption($account, $request->input('video_id'), $request->input('language'), $request->input('name'), $content);

        return response()->json($result);
    }

    public function destroyCaption(GoogleApiService $googleApi, string $captionId)
    {
        $account = $this->getYouTubeAccount();
        if (!$account) return response()->json(['error' => 'No YouTube account connected'], 422);

        return response()->json($googleApi->deleteCaption($account, $captionId));
    }

    public function downloadCaption(GoogleApiService $googleApi, string $captionId)
    {
        $account = $this->getYouTubeAccount();
        if (!$account) return response()->json(['error' => 'No YouTube account connected'], 422);

        $content = $googleApi->downloadCaption($account, $captionId, 'srt');
        if ($content === null) {
            return response()->json(['error' => 'Failed to download caption'], 500);
        }

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="caption.srt"',
        ]);
    }

    public function updateCaption(Request $request, GoogleApiService $googleApi, string $captionId)
    {
        $request->validate([
            'video_id' => ['required', 'string', 'max:30'],
            'language' => ['required', 'string', 'max:10'],
            'name' => ['required', 'string', 'max:150'],
            'file' => ['required', 'file', 'max:2048'],
        ]);
        $account = $this->getYouTubeAccount();
        if (!$account) return response()->json(['error' => 'No YouTube account connected'], 422);

        $content = file_get_contents($request->file('file')->getRealPath());
        return response()->json($googleApi->updateCaption($account, $captionId, $request->input('video_id'), $request->input('language'), $request->input('name'), $content));
    }

    // ---- Phase 3: Live + Settings ----
    public function studioLive(GoogleApiService $googleApi)
    {
        $account = $this->getYouTubeAccount();
        if (!$account) return response()->json(['error' => 'No YouTube account connected']);

        return response()->json($googleApi->getLiveBroadcasts($account, 25));
    }

    public function studioSettings(GoogleApiService $googleApi)
    {
        $account = $this->getYouTubeAccount();
        if (!$account) return response()->json(['error' => 'No YouTube account connected']);

        return response()->json($googleApi->getChannelSettings($account));
    }

    public function updateSettings(Request $request, GoogleApiService $googleApi)
    {
        $data = $request->validate([
            'channel_id' => ['required', 'string', 'max:60'],
            'keywords' => ['nullable', 'string', 'max:1000'],
        ]);
        $account = $this->getYouTubeAccount();
        if (!$account) return response()->json(['error' => 'No YouTube account connected'], 422);

        return response()->json($googleApi->updateChannelKeywords($account, $data['channel_id'], $data['keywords'] ?? ''));
    }

    public function liveChat(GoogleApiService $googleApi)
    {
        $liveChatId = (string) request('live_chat_id');
        if ($liveChatId === '') {
            return response()->json(['error' => 'Missing live chat id', 'items' => []]);
        }
        $account = $this->getYouTubeAccount();
        if (!$account) return response()->json(['error' => 'No YouTube account connected'], 422);

        return response()->json($googleApi->getLiveChatMessages($account, $liveChatId));
    }

    public function studioComments()
    {
        $account = $this->getYouTubeAccount();

        if (!$account) {
            return response()->json(['error' => 'No YouTube account connected']);
        }

        $filter = request('filter', 'all');
        $videoId = request('video_id');

        try {
            $channel = $this->activeChannel($account);
            if (!$channel) {
                return response()->json(['comments' => [], 'connected' => false]);
            }

            $query = YouTubeComment::where('channel_id', $channel->id)
                ->where('parent_id', null) // Only top-level comments
                ->with(['replies' => function ($q) {
                    $q->orderBy('published_at', 'asc')->where('is_public', true);
                }])
                ->where('is_public', true);

            if ($videoId) {
                $query->where('video_id', $videoId);
            }

            // Apply filter
            if ($filter === 'unanswered') {
                $query->whereDoesntHave('replies');
            } elseif ($filter === 'replied') {
                $query->whereHas('replies');
            }

            $comments = $query->orderBy('published_at', 'desc')->paginate(20);

            $channelTotal = YouTubeComment::where('channel_id', $channel->id)->count();

            return response()->json([
                'comments' => $comments->items(),
                'pagination' => [
                    'current_page' => $comments->currentPage(),
                    'last_page' => $comments->lastPage(),
                    'total' => $comments->total(),
                ],
                'total_comments' => $channelTotal,
                'total_threads' => $comments->total(),
            ]);
        } catch (\Exception $e) {
            Log::error('Studio comments error', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Failed to load comments']);
        }
    }

    public function studioSyncLogs()
    {
        $logs = \App\Models\YouTubeSyncLog::where('user_id', Auth::id())
            ->orderByDesc('started_at')
            ->take(50)
            ->get();

        return response()->json(['logs' => $logs]);
    }

    public function studioSync()
    {
        $account = $this->getYouTubeAccount();

        if (!$account) {
            return response()->json(['message' => 'No YouTube account connected'], 422);
        }

        $userId = Auth::id();
        $channel = $this->activeChannel($account);

        // Cooldown (default 5 min)
        $cooldown = (int) config('youtube.sync_cooldown_seconds', 300);
        $cdKey = 'yt_sync_cd:' . $userId;
        $until = (int) \Illuminate\Support\Facades\Cache::get($cdKey, 0);
        if ($until > now()->timestamp) {
            $remaining = $until - now()->timestamp;
            return response()->json([
                'message' => 'Refresh on cooldown',
                'retry_after' => $remaining,
                'cooldown' => true,
            ], 429);
        }

        // Daily quota budget (units) — resets midnight Pacific (approx via app tz).
        $budget = (int) config('youtube.daily_quota_budget', 8000);
        $spent = (int) \App\Models\YouTubeSyncLog::where('user_id', $userId)
            ->whereDate('started_at', now()->timezone('America/Los_Angeles')->toDateString())
            ->sum('quota_units_used');
        if ($spent >= $budget) {
            return response()->json([
                'message' => 'YouTube API quota reached for today. Please try again later.',
                'quota_reached' => true,
            ], 429);
        }

        try {
            // Run synchronously so the button visibly works without a queue worker.
            \App\Jobs\YouTubeSyncJob::dispatchSync($userId, $channel?->id, 'full');

            \Illuminate\Support\Facades\Cache::put($cdKey, now()->addSeconds($cooldown)->timestamp, $cooldown);
            $fresh = $channel ? $channel->fresh() : null;

            return response()->json([
                'message' => 'Sync completed',
                'last_synced_at' => $fresh?->last_synced_at?->toIso8601String(),
                'retry_after' => $cooldown,
            ]);
        } catch (\Throwable $e) {
            Log::error('Manual sync failed', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Sync failed: ' . $e->getMessage()], 500);
        }
    }

    public function studioChannels(GoogleApiService $googleApi)
    {
        $account = $this->getYouTubeAccount();

        if (!$account) {
            return response()->json(['error' => 'No YouTube account connected']);
        }

        $channels = $googleApi->getUserChannels($account);
        return response()->json($channels);
    }

    public function studioSwitchChannel(Request $request, GoogleApiService $googleApi)
    {
        $request->validate([
            'channel_id' => 'required|string',
        ]);

        $account = $this->getYouTubeAccount();

        if (!$account) {
            return response()->json(['error' => 'No YouTube account connected'], 422);
        }

        $channelId = $request->input('channel_id');

        // Verify the channel belongs to this account
        $channels = $googleApi->getUserChannels($account);
        $channel = collect($channels['channels'] ?? [])->firstWhere('id', $channelId);

        if (!$channel) {
            return response()->json(['error' => 'Channel not found'], 404);
        }

        // Store the selected channel in session or user preference
        session(['youtube_channel_id' => $channelId]);

        return response()->json(['channel' => $channel]);
    }

}
