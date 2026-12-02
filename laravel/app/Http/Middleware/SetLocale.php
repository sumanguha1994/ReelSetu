<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const SUPPORTED = ['en', 'bn', 'hi', 'hinglish', 'benglish'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = Session::get('locale') ?? $request->cookie('reelsetu_locale') ?? config('app.locale', 'en');

        if (!in_array($locale, self::SUPPORTED, true)) {
            $locale = 'en';
        }

        App::setLocale($locale);

        return $next($request);
    }
}
