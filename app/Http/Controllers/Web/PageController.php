<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        return view('web.home');
    }

    public function about(): View
    {
        return view('web.about');
    }

    public function contact(): View
    {
        return view('web.contact');
    }
}
