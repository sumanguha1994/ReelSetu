<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SocialAccount;
use App\Services\MetaApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class MetaAuthController extends Controller
{
    public function redirect(Request $request)
    {
        $request->session()->put('meta_state', $state = Str::random(40));
        $request->session()->put('meta_account_type', $request->get('account_type', 'page'));

        return Socialite::driver('facebook')
            ->scopes(['pages_show_list', 'pages_read_engagement', 'instagram_basic', 'instagram_content_publish', 'pages_read_user_content'])
            ->with(['state' => $state, 'auth_type' => 'rerequest'])
            ->redirect();
    }

    public function callback(Request $request, MetaApiService $metaApi)
    {
        if ($request->get('error')) {
            return redirect()->route('dashboard')
                ->with('error', 'Meta authorization was denied: ' . $request->get('error_description', $request->get('error')));
        }

        if ($request->get('state') !== $request->session()->pull('meta_state')) {
            return redirect()->route('dashboard')
                ->with('error', 'Invalid OAuth state. Please try again.');
        }

        try {
            $facebookUser = Socialite::driver('facebook')->stateless()->user();

            $pages = $metaApi->getUserPages($facebookUser->token);

            if ($pages->isEmpty()) {
                return redirect()->route('dashboard')
                    ->with('error', 'No Facebook Pages found. You need a Facebook Page to connect Instagram.');
            }

            $request->session()->put('meta_user_token', $facebookUser->token);
            $request->session()->put('meta_pages', $pages);
            $request->session()->put('meta_user', [
                'id' => $facebookUser->getId(),
                'name' => $facebookUser->getName(),
                'email' => $facebookUser->getEmail(),
            ]);

            return view('auth.meta-select-pages', [
                'pages' => $pages,
                'user' => $facebookUser,
            ]);
        } catch (\Exception $e) {
            return redirect()->route('dashboard')
                ->with('error', 'Failed to connect Meta account: ' . $e->getMessage());
        }
    }

    public function selectPages(Request $request)
    {
        $request->validate([
            'pages' => ['required', 'array', 'min:1'],
            'pages.*' => ['string'],
        ]);

        $user = Auth::user();
        $userToken = $request->session()->pull('meta_user_token');
        $pages = $request->session()->pull('meta_pages', collect());
        $selectedPageIds = $request->input('pages');

        $connectedCount = 0;

        foreach ($selectedPageIds as $pageId) {
            $page = $pages->firstWhere('id', $pageId);

            if (!$page) {
                continue;
            }

            $pageAccessToken = $metaApi->getPageAccessToken($userToken, $pageId);

            if (!$pageAccessToken) {
                continue;
            }

            $instagramAccount = $metaApi->getInstagramAccount($pageAccessToken, $pageId);

            SocialAccount::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'provider' => 'facebook',
                    'provider_id' => $pageId,
                ],
                [
                    'account_name' => $page['name'],
                    'account_type' => 'page',
                    'access_token' => $pageAccessToken,
                    'token_expires_at' => now()->addDays(60),
                    'metadata' => array_merge($page, [
                        'instagram_account' => $instagramAccount,
                        'avatar_url' => $page['picture']['data']['url'] ?? null,
                    ]),
                    'is_active' => true,
                ]
            );

            $connectedCount++;

            if ($instagramAccount) {
                $instagramToken = $metaApi->getInstagramAccessToken($pageAccessToken, $instagramAccount['id']);

                if ($instagramToken) {
                    SocialAccount::updateOrCreate(
                        [
                            'user_id' => $user->id,
                            'provider' => 'instagram',
                            'provider_id' => $instagramAccount['id'],
                        ],
                        [
                            'account_name' => $instagramAccount['username'],
                            'account_type' => $instagramAccount['account_type'] ?? 'business',
                            'access_token' => $instagramToken,
                            'token_expires_at' => now()->addDays(60),
                            'metadata' => array_merge($instagramAccount, [
                                'facebook_page_id' => $pageId,
                                'avatar_url' => $instagramAccount['profile_picture_url'] ?? null,
                            ]),
                            'is_active' => true,
                        ]
                    );
                    $connectedCount++;
                }
            }
        }

        return redirect()->route('dashboard')
            ->with('success', "Successfully connected {$connectedCount} account(s)!");
    }

    public function disconnect(Request $request, string $provider, string $providerId)
    {
        $request->validate([
            'confirm' => ['required', 'accepted'],
        ]);

        $account = SocialAccount::where([
            'user_id' => Auth::id(),
            'provider' => $provider,
            'provider_id' => $providerId,
        ])->firstOrFail();

        $account->delete();

        if ($provider === 'facebook') {
            $instagramAccounts = SocialAccount::where([
                'user_id' => Auth::id(),
                'provider' => 'instagram',
            ])->where('metadata->facebook_page_id', $providerId)->get();

            foreach ($instagramAccounts as $igAccount) {
                $igAccount->delete();
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => ucfirst($provider) . ' account disconnected successfully.']);
        }

        return redirect()->route('dashboard')
            ->with('success', ucfirst($provider) . ' account disconnected successfully.');
    }
}