<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function privacy(Request $request)
    {
        return view('pages.privacy');
    }

    public function terms(Request $request)
    {
        return view('pages.terms');
    }

    public function blocked(Request $request)
    {
        return view('pages.blocked');
    }
}