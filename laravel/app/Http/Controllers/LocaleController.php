<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function switch(Request $request, string $locale)
    {
        if (!in_array($locale, SetLocale::SUPPORTED, true)) {
            $locale = 'en';
        }

        $request->session()->put('locale', $locale);

        return redirect()
            ->back()
            ->withCookie(cookie('reelsetu_locale', $locale, 60 * 24 * 365, '/', null, false, true, false, 'Lax'));
    }
}
