<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Models\SocialAccount;
use App\Services\GoogleApiService;
use App\Services\MetaApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProcessScheduledPosts extends Command
{
    protected $signature = 'posts:process-scheduled';
    protected $description = 'Process scheduled posts that are due for publishing';

    public function handle(): int
    {
        $posts = Post::where('status', 'scheduled')
            ->where('scheduled_at', '<=', now())
            ->with('user')
            ->get();

        if ($posts->isEmpty()) {
            $this->info('No scheduled posts to process.');
            return Command::SUCCESS;
        }

        $this->info("Processing {$posts->count()} scheduled post(s)...");

        foreach ($posts as $post) {
            $this->processPost($post);
        }

        $this->info('Scheduled posts processing completed.');
        return Command::SUCCESS;
    }

    protected function processPost(Post $post): void
    {
        try {
            $connectedAccounts = SocialAccount::where('user_id', $post->user_id)
                ->active()
                ->whereIn('provider', $post->platforms)
                ->get()
                ->keyBy('provider');

            $missingPlatforms = array_diff($post->platforms, $connectedAccounts->keys()->toArray());
            if (!empty($missingPlatforms)) {
                $post->update([
                    'status' => 'failed',
                    'error_message' => 'Missing connected accounts: ' . implode(', ', $missingPlatforms),
                ]);
                Log::warning("Scheduled post {$post->id} failed: missing accounts for " . implode(', ', $missingPlatforms));
                return;
            }

            $post->update(['status' => 'publishing']);

            $results = [];
            foreach ($connectedAccounts as $platform => $account) {
                $platformResult = \App\Models\PlatformResult::where('post_id', $post->id)
                    ->where('platform', $platform)
                    ->first();

                $platformResult?->update(['status' => 'publishing']);

                try {
                    $result = match ($platform) {
                        'facebook' => $this->publishToFacebook($post, $account),
                        'instagram' => $this->publishToInstagram($post, $account),
                        'youtube' => $this->publishToYouTube($post, $account),
                        default => ['success' => false, 'error' => 'Unknown platform'],
                    };

                    if ($result['success']) {
                        $platformResult?->update([
                            'status' => 'published',
                            'platform_post_id' => $result['post_id'] ?? null,
                            'metadata' => $result['metadata'] ?? null,
                            'published_at' => now(),
                        ]);
                        $results[$platform] = ['status' => 'published', 'post_id' => $result['post_id']];
                    } else {
                        $platformResult?->update([
                            'status' => 'failed',
                            'error_message' => $result['error'] ?? 'Unknown error',
                        ]);
                        $results[$platform] = ['status' => 'failed', 'error' => $result['error']];
                    }
                } catch (\Exception $e) {
                    Log::error("Scheduled publishing to {$platform} failed for post {$post->id}", [
                        'error' => $e->getMessage(),
                    ]);
                    $platformResult?->update([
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
        } catch (\Exception $e) {
            Log::error("Failed to process scheduled post {$post->id}", ['error' => $e->getMessage()]);
            $post->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }
    }

    protected function publishToFacebook(Post $post, SocialAccount $account): array
    {
        $metaApi = app(MetaApiService::class);
        $videoUrl = Storage::disk('local')->url($post->video_path);
        $caption = $this->buildCaption($post);

        $containerId = $metaApi->createMediaContainer($account->access_token, $videoUrl, $caption, 'REELS');
        if (!$containerId) {
            return ['success' => false, 'error' => 'Failed to create media container'];
        }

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

        $containerId = $metaApi->createMediaContainer($account->access_token, $videoUrl, $caption, 'REELS');
        if (!$containerId) {
            return ['success' => false, 'error' => 'Failed to create Instagram media container'];
        }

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
        $googleApi = app(GoogleApiService::class);
        $videoPath = Storage::disk('local')->path($post->video_path);
        $caption = $this->buildCaption($post);
        $hashtags = $post->hashtags ? ' ' . implode(' ', $post->hashtags) : '';

        $videoId = $googleApi->uploadVideo($account, $videoPath, [
            'title' => \Illuminate\Support\Str::limit($post->caption ?? $post->video_filename, 100),
            'description' => $caption . $hashtags,
            'tags' => $post->hashtags ?? [],
            'category_id' => '22',
            'privacy' => 'public',
            'publish_at' => $post->scheduled_at?->format('c'),
        ]);

        if ($videoId) {
            return ['success' => true, 'post_id' => $videoId];
        }

        return ['success' => false, 'error' => 'Failed to upload to YouTube'];
    }

    protected function buildCaption(Post $post): string
    {
        $caption = $post->caption ?? '';
        $hashtags = $post->hashtags ? ' ' . implode(' ', $post->hashtags) : '';
        return $caption . $hashtags;
    }
}