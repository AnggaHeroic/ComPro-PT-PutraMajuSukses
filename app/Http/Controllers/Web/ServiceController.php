<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\ServiceCategoryService;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function __construct(private ServiceCategoryService $categoryService) {}

    public function index(): View
    {
        return view('web.services', ['categories' => $this->categoryService->published()]);
    }

    public function category(string $category): View
    {
        return view('web.service-category', ['category' => $this->categoryService->findPublishedWithActivities($category)]);
    }

    public function detail(string $category, string $activity): View
    {
        $category = $this->categoryService->findPublished($category);
        $activity = $this->categoryService->findPublishedActivity($category, $activity);

        return view('web.service-detail', [
            'category' => $category,
            'activity' => $activity,
            'gallery' => $activity->images->pluck('image_url')->filter()->values()->all(),
        ]);
    }
}
