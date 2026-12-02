<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PlatformResult;
use App\Models\Post;
use App\Models\SocialAccount;
use App\Services\CaptionBurnService;
use App\Services\GoogleApiService;
use App\Services\MetaApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PostController extends Controller
{
    public function store(Request $request)
    {
        if (is_string($request->platforms)) {
            $decodedPlatforms = json_decode($request->platforms, true);
            $request->merge([
                'platforms' => is_array($decodedPlatforms)
                    ? array_map('strtolower', $decodedPlatforms)
                    : $request->platforms
            ]);
        }

        if (is_string($request->hashtags)) {
            $decodedHashtags = json_decode($request->hashtags, true);
            if (is_array($decodedHashtags)) {
                $request->merge(['hashtags' => $decodedHashtags]);
            }
        }

        if (!$request->hasFile('video') || !$request->file('video')->isValid()) {
            return response()->json([
                'message' => 'PHP Upload Error: ' . ($request->file('video')?->getErrorMessage() ?? 'No file received (post_max_size exceeded)'),
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size' => ini_get('post_max_size'),
            ], 422);
        }

        $request->validate([
            'video' => ['required', 'file', 'mimes:mp4,mov', 'max:102400'], // 100MB max
            'caption' => ['nullable', 'string', 'max:2200'],
            'platforms' => ['required', 'array', 'min:1'],
            'platforms.*' => ['string', 'in:facebook,instagram,youtube'],
            'schedule' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'language' => ['nullable', 'string'],
            'style' => ['nullable', 'string'],
            'hashtags' => ['nullable', 'array'],
            'thumbnail' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'category_id' => ['nullable', 'string', 'max:10'],
            'made_for_kids' => ['nullable', 'boolean'],
            'contains_synthetic' => ['nullable', 'boolean'],
            'upload_id' => ['nullable', 'string', 'max:64'],
        ]);

        $user = Auth::user();
        $video = $request->file('video');
        $platforms = $request->input('platforms');
        $scheduleAt = $request->input('schedule') ? \Carbon\Carbon::parse($request->input('schedule')) : null;

        // Verify user has connected accounts for selected platforms
        $connectedAccounts = SocialAccount::where('user_id', $user->id)
            ->active()
            ->whereIn('provider', $platforms)
            ->get()
            ->keyBy('provider');

        $missingPlatforms = array_diff($platforms, $connectedAccounts->keys()->toArray());
        if (!empty($missingPlatforms)) {
            return response()->json([
                'message' => 'Missing connected accounts for: ' . implode(', ', $missingPlatforms),
            ], 422);
        }

        // Store video
        $videoPath = $video->store('videos/' . $user->id, 'local');
        $videoFilename = $video->getClientOriginalName();
        $videoSize = $video->getSize();

        // Create post record
        $post = Post::create([
            'user_id' => $user->id,
            'video_path' => $videoPath,
            'video_filename' => $videoFilename,
            'video_size' => $videoSize,
            'caption' => $request->input('caption'),
            'hashtags' => $request->input('hashtags', []),
            'language' => $request->input('language', 'English'),
            'subtitle_style' => $request->input('style', 'Modern'),
            'platforms' => $platforms,
            'status' => $scheduleAt ? 'scheduled' : 'pending',
            'scheduled_at' => $scheduleAt,
        ]);

        // Create platform results
        foreach ($platforms as $platform) {
            PlatformResult::create([
                'post_id' => $post->id,
                'platform' => $platform,
                'status' => 'pending',
            ]);
        }

        if ($scheduleAt) {
            return response()->json([
                'message' => "Video scheduled for {$scheduleAt->format('M d, Y H:i')}. Platforms: " . implode(', ', $platforms),
            ]);
        }

        // Process publishing asynchronously
        $this->publishToPlatforms($post, $connectedAccounts);

        $post->refresh();

        if ($post->status === 'failed') {
            $errors = collect($post->platform_results)->pluck('error')->filter()->implode(', ');
            return response()->json([
                'message' => 'Publishing failed: ' . ($errors ?: 'Check logs'),
            ], 422);
        }

        return response()->json([
            'message' => 'Video published successfully! Platforms: ' . implode(', ', $platforms),
        ]);
    }

    protected function publishToPlatforms(Post $post, $connectedAccounts)
    {
        $post->update(['status' => 'publishing']);
        $results = [];
        foreach ($connectedAccounts as $platform => $account) {
            $platformResult = PlatformResult::where('post_id', $post->id)
                ->where('platform', $platform)
                ->first();

            $platformResult->update(['status' => 'publishing']);

            try {
                $result = match ($platform) {
                    // 'facebook' => $this->publishToFacebook($post, $account),
                    // 'instagram' => $this->publishToInstagram($post, $account),
                    'youtube' => $this->publishToYouTube($post, $account),
                    default => ['success' => false, 'error' => 'Unknown platform'],
                };

                if ($result['success']) {
                    $fill = [
                        'status' => 'published',
                        'platform_post_id' => $result['post_id'] ?? null,
                        'metadata' => $result['metadata'] ?? null,
                        'published_at' => now(),
                    ];
                    if (\Illuminate\Support\Facades\Schema::hasColumn('platform_results', 'response_json')) {
                        $fill['response_json'] = $result['response'] ?? null;
                    }
                    $platformResult->update($fill);
                    $results[$platform] = ['status' => 'published', 'post_id' => $result['post_id']];
                } else {
                    $fill = [
                        'status' => 'failed',
                        'error_message' => $result['error'] ?? 'Unknown error',
                    ];
                    if (\Illuminate\Support\Facades\Schema::hasColumn('platform_results', 'error_json')) {
                        $fill['error_json'] = ['message' => $result['error'] ?? null, 'code' => $result['error_code'] ?? null];
                    }
                    $platformResult->update($fill);
                    $results[$platform] = ['status' => 'failed', 'error' => $result['error']];
                }
            } catch (\Exception $e) {
                Log::error("Publishing to {$platform} failed", [
                    'post_id' => $post->id,
                    'error' => $e->getMessage(),
                ]);
                $platformResult->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                ]);
                $results[$platform] = ['status' => 'failed', 'error' => $e->getMessage()];
            }
        }

        $post->update([
            'status' => collect($results)->every(fn($r) => $r['status'] === 'published') ? 'published' : 'failed',
            'platform_results' => $results,
            'published_at' => now(),
        ]);
    }

    protected function publishToFacebook(Post $post, SocialAccount $account): array
    {
        $metaApi = app(MetaApiService::class);
        $videoUrl = Storage::disk('local')->url($post->video_path);
        $caption = $this->buildCaption($post);

        // Create media container
        $containerId = $metaApi->createMediaContainer($account->access_token, $videoUrl, $caption, 'REELS');
        if (!$containerId) {
            return ['success' => false, 'error' => 'Failed to create media container'];
        }

        // Wait for processing and publish
        $maxAttempts = 30;
        $attempts = 0;
        while ($attempts < $maxAttempts) {
            $status = $metaApi->getMediaStatus($account->access_token, $containerId);
            if (!$status) {
                return ['success' => false, 'error' => 'Failed to get media status'];
            }

            if (($status['status_code'] ?? '') === 'FINISHED') {
                $publishedId = $metaApi->publishVideo($account->access_token, $containerId);
                if ($publishedId) {
                    return ['success' => true, 'post_id' => $publishedId, 'metadata' => ['container_id' => $containerId]];
                }
                return ['success' => false, 'error' => 'Failed to publish video'];
            }

            if (($status['status_code'] ?? '') === 'ERROR') {
                return ['success' => false, 'error' => 'Media processing failed: ' . ($status['status'] ?? 'Unknown error')];
            }

            sleep(10);
            $attempts++;
        }

        return ['success' => false, 'error' => 'Media processing timeout'];
    }

    protected function publishToInstagram(Post $post, SocialAccount $account): array
    {
        $metaApi = app(MetaApiService::class);
        $videoUrl = Storage::disk('local')->url($post->video_path);
        $caption = $this->buildCaption($post);

        // Create media container for Instagram Reels
        $containerId = $metaApi->createMediaContainer($account->access_token, $videoUrl, $caption, 'REELS');
        if (!$containerId) {
            return ['success' => false, 'error' => 'Failed to create Instagram media container'];
        }

        // Wait for processing and publish
        $maxAttempts = 30;
        $attempts = 0;
        while ($attempts < $maxAttempts) {
            $status = $metaApi->getMediaStatus($account->access_token, $containerId);
            if (!$status) {
                return ['success' => false, 'error' => 'Failed to get media status'];
            }

            if (($status['status_code'] ?? '') === 'FINISHED') {
                $publishedId = $metaApi->publishVideo($account->access_token, $containerId);
                if ($publishedId) {
                    return ['success' => true, 'post_id' => $publishedId, 'metadata' => ['container_id' => $containerId]];
                }
                return ['success' => false, 'error' => 'Failed to publish Instagram video'];
            }

            if (($status['status_code'] ?? '') === 'ERROR') {
                return ['success' => false, 'error' => 'Media processing failed: ' . ($status['status'] ?? 'Unknown error')];
            }

            sleep(10);
            $attempts++;
        }

        return ['success' => false, 'error' => 'Media processing timeout'];
    }

    protected function publishToYouTube(Post $post, SocialAccount $account): array
    {
        // ReelSetu per-user daily upload cap (separate from API quota).
        $limit = (int) config('youtube.daily_upload_limit', 5);
        $day = now()->timezone('America/Los_Angeles')->toDateString();
        $key = 'yt_uploads:' . $post->user_id . ':' . $day;
        $used = (int) \Illuminate\Support\Facades\Cache::get($key, 0);
        if ($used >= $limit) {
            $secondsLeft = now()->timezone('America/Los_Angeles')->endOfDay()->diffInSeconds(now());
            return [
                'success' => false,
                'error' => "ReelSetu daily upload limit reached ({$limit}/day). Resets in about " . max(1, (int) ceil($secondsLeft / 3600)) . "h.",
                'error_code' => 'reelsetu_daily_limit',
            ];
        }

        $googleApi = app(GoogleApiService::class);
        $captionService = app(CaptionBurnService::class);
        $originalPath = Storage::disk('local')->path($post->video_path);
        $caption = $this->buildCaption($post);
        $hashtags = $post->hashtags ? ' ' . implode(' ', $post->hashtags) : '';

        $videoPath = $captionService->burn(
            $originalPath,
            $post->caption ?? '',
            $post->subtitle_style ?? 'Modern',
            $post->language ?? 'English'
        );

        $result = $googleApi->uploadVideo($account, $videoPath, [
            'title' => Str::limit($post->caption ?? $post->video_filename, 100),
            'description' => $caption . $hashtags,
            'tags' => $post->hashtags ?? [],
            'category_id' => request('category_id') ?: '22',
            'privacy' => 'public',
            'publish_at' => $post->scheduled_at?->format('c'),
            'made_for_kids' => request()->boolean('made_for_kids'),
            'contains_synthetic' => request()->boolean('contains_synthetic'),
            'upload_id' => request('upload_id'),
        ]);

        if ($videoPath !== $originalPath) {
            $captionService->cleanup($videoPath);
        }

        if (empty($result['video_id'])) {
            return [
                'success' => false,
                'error' => $this->friendlyUploadError($result['error_code'] ?? null, $result['error'] ?? null),
                'error_code' => $result['error_code'] ?? null,
            ];
        }

        $videoId = $result['video_id'];

        // Count a successful upload against the ReelSetu daily cap.
        \Illuminate\Support\Facades\Cache::put($key, $used + 1, now()->timezone('America/Los_Angeles')->endOfDay());

        // Optional thumbnail upload (needs channel phone verification).
        $thumbMessage = null;
        if (request()->hasFile('thumbnail')) {
            $thumb = request()->file('thumbnail');
            if ($thumb && $thumb->isValid()) {
                $thumbResult = $googleApi->uploadThumbnail($account, $videoId, $thumb->getRealPath());
                if (empty($thumbResult['success'])) {
                    $thumbMessage = 'Video uploaded, but the custom thumbnail could not be set (usually needs phone verification on the channel).';
                }
            }
        }

        return [
            'success' => true,
            'post_id' => $videoId,
            'thumbnail_warning' => $thumbMessage,
            'response' => $result['response'] ?? null,
        ];
    }

    protected function friendlyUploadError(?string $code, ?string $message): string
    {
        return match ($code) {
            'uploadLimitExceeded' => 'This channel has reached its YouTube upload limit. Try again later.',
            'quotaExceeded' => 'YouTube API quota exceeded for today. Try again after midnight Pacific.',
            'forbidden', 'insufficientPermissions' => 'The connected account lacks permission to upload. Reconnect and grant the upload scope.',
            default => $message ?: 'Failed to upload to YouTube',
        };
    }

    protected function buildCaption(Post $post): string
    {
        $caption = $post->caption ?? '';
        $hashtags = $post->hashtags ? ' ' . implode(' ', $post->hashtags) : '';
        return $caption . $hashtags;
    }
}
