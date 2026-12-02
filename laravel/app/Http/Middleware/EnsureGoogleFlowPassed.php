<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class EnsureGoogleFlowPassed
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('local')) {
            return $next($request);
        }

        $passed = Session::get('turnstile_passed');
        $passedAt = Session::get('turnstile_passed_at');

        if (!$passed || !$passedAt) {
            return redirect()->route('login')
                ->with('error', 'Invalid login flow. Please start from the login page.');
        }

        // Check if token is older than 10 minutes
        if (\Illuminate\Support\Carbon::parse($passedAt)->addMinutes(10)->isPast()) {
            Session::forget(['turnstile_passed', 'turnstile_passed_at']);
            return redirect()->route('login')
                ->with('error', 'Login session expired. Please try again.');
        }

        return $next($request);
    }
}