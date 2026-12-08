<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use App\Services\PageContentService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboardService, private PageContentService $pageService) {}

    public function index(): View
    {
        return view('admin.dashboard', [
            ...$this->dashboardService->summary(),
            'pages' => $this->pageService->definitions(),
        ]);
    }
}
