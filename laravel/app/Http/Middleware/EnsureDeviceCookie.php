<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeviceCookie
{
    public function handle(Request $request, Closure $next): Response
    {
        $deviceId = $request->cookie('rs_device');

        if (!$deviceId) {
            $deviceId = (string) Str::uuid();
            $response = $next($request);
            
            return $response->withCookie(
                cookie('rs_device', $deviceId, 60 * 24 * 365 * 2, '/', null, true, true, false, 'Lax')
            );
        }

        // If user is logged in and doesn't have device_id, save it
        if ($request->user() && !$request->user()->device_id) {
            $request->user()->update(['device_id' => $deviceId]);
        }

        return $next($request);
    }
}