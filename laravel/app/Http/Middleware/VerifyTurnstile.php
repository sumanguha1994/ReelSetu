<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class VerifyTurnstile
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('local')) {
            Session::put('turnstile_passed', true);
            Session::put('turnstile_passed_at', now());
            return $next($request);
        }

        $token = $request->input('cf-turnstile-response');

        if (!$token) {
            return redirect()->route('login')
                ->with('error', 'Security verification required. Please try again.');
        }

        $turnstileService = app(\App\Services\TurnstileService::class);
        $verified = $turnstileService->verify($token, $request->ip());

        if (!$verified) {
            return redirect()->route('login')
                ->with('error', 'Security verification failed. Please try again.');
        }

        // Set session flag valid for 10 minutes
        Session::put('turnstile_passed', true);
        Session::put('turnstile_passed_at', now());

        return $next($request);
    }
}