<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Models\YouTubeChannel;
use App\Services\GoogleApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request)
    {
        $request->session()->put('google_state', $state = Str::random(40));

        $scopes = [
            'https://www.googleapis.com/auth/youtube',
            'https://www.googleapis.com/auth/youtube.upload',
            'https://www.googleapis.com/auth/youtube.readonly',
            'https://www.googleapis.com/auth/youtube.force-ssl',
            'https://www.googleapis.com/auth/yt-analytics.readonly',
        ];
        if (config('youtube.request_monetary_scope', false)) {
            $scopes[] = 'https://www.googleapis.com/auth/yt-analytics-monetary.readonly';
        }

        return Socialite::driver('google')
            ->scopes($scopes)
            ->with([
                'state' => $state,
                'access_type' => 'offline',
                'prompt' => 'consent',
            ])
            ->redirect();
    }

    public function callback(Request $request, GoogleApiService $googleApi)
    {
        if ($request->get('error')) {
            return redirect()->route('dashboard')
                ->with('error', 'Google authorization was denied: ' . $request->get('error_description', $request->get('error')));
        }

        if ($request->get('state') !== $request->session()->pull('google_state')) {
            return redirect()->route('dashboard')
                ->with('error', 'Invalid OAuth state. Please try again.');
        }

        try {
            $googleUser = Socialite::driver('google')
                ->setHttpClient(new \GuzzleHttp\Client(['verify' => false]))
                ->stateless()->user();

            $channel = $googleApi->getUserChannel($googleUser->token);

            if (!$channel) {
                return redirect()->route('dashboard')
                    ->with('error', 'No YouTube channel found for this account.');
            }

            $user = Auth::user();

            // Create/update SocialAccount
            $socialAccount = SocialAccount::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'provider' => 'youtube',
                    'provider_id' => $channel['id'],
                ],
                [
                    'account_name' => $channel['snippet']['title'],
                    'account_type' => 'channel',
                    'access_token' => $googleUser->token,
                    'refresh_token' => $googleUser->refreshToken,
                    'token_expires_at' => $googleUser->expiresIn ? now()->addSeconds($googleUser->expiresIn) : now()->addHour(),
                    'metadata' => array_merge($channel, [
                        'avatar_url' => $channel['snippet']['thumbnails']['high']['url'] ?? null,
                    ]),
                    'is_active' => true,
                ]
            );

            // Create/update YouTubeChannel record.
            // channel_id is globally unique, so key on it (a reconnect may use a new social_account id).
            YouTubeChannel::updateOrCreate(
                ['channel_id' => $channel['id']],
                [
                    'social_account_id' => $socialAccount->id,
                    'user_id' => $user->id,
                    'title' => $channel['snippet']['title'],
                    'handle' => $channel['snippet']['customUrl'] ?? null,
                    'description' => $channel['snippet']['description'] ?? null,
                    'custom_url' => $channel['snippet']['customUrl'] ?? null,
                    'country' => $channel['snippet']['country'] ?? null,
                    'published_at' => $channel['snippet']['publishedAt'] ?? null,
                    'thumbnail_url' => $channel['snippet']['thumbnails']['high']['url'] ?? $channel['snippet']['thumbnails']['default']['url'] ?? null,
                    'banner_url' => $channel['brandingSettings']['image']['bannerExternalUrl'] ?? null,
                    'subscriber_count' => (int) ($channel['statistics']['subscriberCount'] ?? 0),
                    'view_count' => (int) ($channel['statistics']['viewCount'] ?? 0),
                    'video_count' => (int) ($channel['statistics']['videoCount'] ?? 0),
                    'subscriber_count_hidden' => (bool) ($channel['statistics']['hiddenSubscriberCount'] ?? false),
                    'branding_settings' => $channel['brandingSettings'] ?? null,
                    'content_owner_details' => $channel['contentOwnerDetails'] ?? null,
                    'status' => $channel['status'] ?? null,
                    'last_synced_at' => now(),
                ]
            );

            return redirect()->route('dashboard')
                ->with('success', 'YouTube channel connected successfully!');
        } catch (\Exception $e) {
            return redirect()->route('dashboard')
                ->with('error', 'Failed to connect YouTube account: ' . $e->getMessage());
        }
    }
}