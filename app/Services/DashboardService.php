<?php

namespace App\Services;

use App\Models\ActivityImage;
use App\Models\ActivityLog;
use App\Models\BusinessActivity;
use App\Models\ServiceCategory;

class DashboardService
{
    /** @return array<string, mixed> */
    public function summary(): array
    {
        return [
            'categoryCount' => ServiceCategory::count(),
            'categoryPublished' => ServiceCategory::published()->count(),
            'activityCount' => BusinessActivity::count(),
            'activityPublished' => BusinessActivity::published()->count(),
            'photoCount' => ActivityImage::count(),
            'activitiesWithGallery' => BusinessActivity::has('images')->count(),
            'recent' => ActivityLog::whereIn('action', ActivityLog::contentActions())
                ->latest('created_at')->latest('id')->limit(5)->get(),
        ];
    }
}
