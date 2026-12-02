<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Laravel\Socialite\Facades\Socialite;

class GoogleLoginController extends Controller
{
    public function start(Request $request)
    {
        $request->session()->put('google_login_state', $state = \Illuminate\Support\Str::random(40));

        return Socialite::driver('google_login')
            ->scopes(['openid', 'email', 'profile'])
            ->with([
                'state' => $state,
                'prompt' => 'select_account',
            ])
            ->redirect();
    }

    public function callback(Request $request, RegistrationService $registrationService)
    {
        if (!app()->environment('local')) {
            if (!$request->session()->get('turnstile_passed')) {
                return redirect()->route('login')
                    ->with('error', 'Invalid login flow. Please start from the login page.');
            }

            $request->session()->forget(['turnstile_passed', 'turnstile_passed_at']);
        }

        if ($request->get('error')) {
            return redirect()->route('login')
                ->with('error', 'Google authorization was denied: ' . $request->get('error_description', $request->get('error')));
        }

        if (!app()->environment('local') && $request->get('state') !== $request->session()->pull('google_login_state')) {
            return redirect()->route('login')
                ->with('error', 'Invalid OAuth state. Please try again.');
        }

        try {
            $googleUser = Socialite::driver('google_login')
                ->setHttpClient(new \GuzzleHttp\Client(['verify' => false]))
                ->stateless()->user();

            if (!$googleUser->getEmail()) {
                return redirect()->route('login')
                    ->with('error', 'Google account must have a verified email address.');
            }

            $user = User::where('google_id', $googleUser->getId())->first();

            if (!$user) {
                $user = User::where('email', $googleUser->getEmail())->first();
            }

            if (!$user) {
                $deviceId = $request->cookie('rs_device');
                $user = $registrationService->registerGoogleUser([
                    'id' => $googleUser->getId(),
                    'email' => $googleUser->getEmail(),
                    'name' => $googleUser->getName() ?? 'User',
                    'avatar' => $googleUser->getAvatar(),
                ], $request->ip(), $deviceId);
            } else {
                $user->update([
                    'last_login_at' => now(),
                    'device_id' => $user->device_id ?? $request->cookie('rs_device'),
                    'ip_address' => $user->ip_address ?? $request->ip(),
                ]);
            }

            if ($user->is_disabled) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->route('blocked')
                    ->with('error', 'Your account has been disabled. Please contact support.');
            }

            $response = redirect()->intended(route('dashboard'));
            
            if (!$user->hasActiveAccess()) {
                $response = $response->withCookie(
                    cookie('rs_ended', '1', 60 * 24 * 365, '/', null, true, true, false, 'Lax')
                );
            }

            Auth::login($user, true);
            $request->session()->regenerate();

            return $response;

        } catch (\Exception $e) {
            return redirect()->route('login')
                ->with('error', 'Failed to sign in with Google: ' . $e->getMessage());
        }
    }
}