<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MetaApiService
{
    protected string $baseUrl = 'https://graph.facebook.com/v20.0';
    protected string $clientId;
    protected string $clientSecret;
    protected string $redirectUri;

    public function __construct()
    {
        $this->clientId = config('services.meta.client_id', env('META_CLIENT_ID'));
        $this->clientSecret = config('services.meta.client_secret', env('META_CLIENT_SECRET'));
        $this->redirectUri = config('services.meta.redirect_uri', env('META_REDIRECT_URI'));
    }

    public function getUserPages(string $userAccessToken): \Illuminate\Support\Collection
    {
        try {
            $response = Http::get("{$this->baseUrl}/me/accounts", [
                'access_token' => $userAccessToken,
                'fields' => 'id,name,category,access_token,picture{url},instagram_business_account{id,username,account_type,profile_picture_url}',
                'limit' => 100,
            ]);

            if (!$response->successful()) {
                Log::error('Failed to fetch user pages', [
                    'status' => $response->status(),
                    'body' => $response->json(),
                ]);
                return collect();
            }

            return collect($response->json('data', []));
        } catch (\Exception $e) {
            Log::error('Error fetching user pages', ['error' => $e->getMessage()]);
            return collect();
        }
    }

    public function getPageAccessToken(string $userAccessToken, string $pageId): ?string
    {
        try {
            $response = Http::get("{$this->baseUrl}/{$pageId}", [
                'access_token' => $userAccessToken,
                'fields' => 'access_token',
            ]);

            if (!$response->successful()) {
                return null;
            }

            return $response->json('access_token');
        } catch (\Exception $e) {
            Log::error('Error getting page access token', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function getInstagramAccount(string $pageAccessToken, string $pageId): ?array
    {
        try {
            $response = Http::get("{$this->baseUrl}/{$pageId}", [
                'access_token' => $pageAccessToken,
                'fields' => 'instagram_business_account{id,username,account_type,profile_picture_url}',
            ]);

            if (!$response->successful()) {
                return null;
            }

            $instagram = $response->json('instagram_business_account');

            return $instagram ?: null;
        } catch (\Exception $e) {
            Log::error('Error getting Instagram account', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function getInstagramAccessToken(string $pageAccessToken, string $instagramId): ?string
    {
        try {
            $response = Http::get("{$this->baseUrl}/{$instagramId}", [
                'access_token' => $pageAccessToken,
                'fields' => 'access_token',
            ]);

            if (!$response->successful()) {
                return null;
            }

            return $response->json('access_token');
        } catch (\Exception $e) {
            Log::error('Error getting Instagram access token', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function refreshAccessToken(string $shortLivedToken): ?array
    {
        try {
            $response = Http::get('https://graph.facebook.com/v20.0/oauth/access_token', [
                'grant_type' => 'fb_exchange_token',
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'fb_exchange_token' => $shortLivedToken,
            ]);

            if (!$response->successful()) {
                Log::error('Failed to refresh token', [
                    'status' => $response->status(),
                    'body' => $response->json(),
                ]);
                return null;
            }

            $data = $response->json();
            $expiresIn = $data['expires_in'] ?? 5184000;

            return [
                'access_token' => $data['access_token'],
                'expires_at' => now()->addSeconds($expiresIn),
            ];
        } catch (\Exception $e) {
            Log::error('Error refreshing access token', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function publishVideo(string $accessToken, string $containerId, string $mediaType = 'REELS'): ?string
    {
        try {
            $response = Http::post("{$this->baseUrl}/{$containerId}/publish", [
                'access_token' => $accessToken,
            ]);

            if (!$response->successful()) {
                Log::error('Failed to publish video', [
                    'status' => $response->status(),
                    'body' => $response->json(),
                ]);
                return null;
            }

            return $response->json('id');
        } catch (\Exception $e) {
            Log::error('Error publishing video', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function createMediaContainer(string $accessToken, string $videoUrl, string $caption, string $mediaType = 'REELS'): ?string
    {
        try {
            $response = Http::post("{$this->baseUrl}/me/media", [
                'access_token' => $accessToken,
                'video_url' => $videoUrl,
                'caption' => $caption,
                'media_type' => $mediaType,
            ]);

            if (!$response->successful()) {
                Log::error('Failed to create media container', [
                    'status' => $response->status(),
                    'body' => $response->json(),
                ]);
                return null;
            }

            return $response->json('id');
        } catch (\Exception $e) {
            Log::error('Error creating media container', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function getMediaStatus(string $accessToken, string $containerId): ?array
    {
        try {
            $response = Http::get("{$this->baseUrl}/{$containerId}", [
                'access_token' => $accessToken,
                'fields' => 'status_code,status',
            ]);

            if (!$response->successful()) {
                return null;
            }

            return $response->json();
        } catch (\Exception $e) {
            Log::error('Error getting media status', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function getInsights(string $accessToken, string $objectId, array $metrics = []): array
    {
        if (empty($metrics)) {
            $metrics = ['impressions', 'reach', 'video_views', 'engagement', 'likes', 'comments', 'shares', 'saves'];
        }

        try {
            $response = Http::get("{$this->baseUrl}/{$objectId}/insights", [
                'access_token' => $accessToken,
                'metric' => implode(',', $metrics),
                'period' => 'lifetime',
            ]);

            if (!$response->successful()) {
                return [];
            }

            return $response->json('data', []);
        } catch (\Exception $e) {
            Log::error('Error getting insights', ['error' => $e->getMessage()]);
            return [];
        }
    }

    public function getComments(string $accessToken, string $mediaId): array
    {
        try {
            $response = Http::get("{$this->baseUrl}/{$mediaId}/comments", [
                'access_token' => $accessToken,
                'fields' => 'id,text,username,timestamp,like_count,replies{id,text,username,timestamp}',
                'order' => 'reverse_chronological',
            ]);

            if (!$response->successful()) {
                return [];
            }

            return $response->json('data', []);
        } catch (\Exception $e) {
            Log::error('Error getting comments', ['error' => $e->getMessage()]);
            return [];
        }
    }

    public function replyToComment(string $accessToken, string $commentId, string $message): ?string
    {
        try {
            $response = Http::post("{$this->baseUrl}/{$commentId}/replies", [
                'access_token' => $accessToken,
                'message' => $message,
            ]);

            if (!$response->successful()) {
                Log::error('Failed to reply to comment', [
                    'status' => $response->status(),
                    'body' => $response->json(),
                ]);
                return null;
            }

            return $response->json('id');
        } catch (\Exception $e) {
            Log::error('Error replying to comment', ['error' => $e->getMessage()]);
            return null;
        }
    }
}