<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureHasAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && !Auth::user()->hasActiveAccess()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Your trial has ended. Choose a plan to keep publishing.',
                ], 403);
            }
            return redirect()->route('dashboard')
                ->with('warning', 'Your trial has ended. Choose a plan to keep publishing.');
        }

        return $next($request);
    }
}