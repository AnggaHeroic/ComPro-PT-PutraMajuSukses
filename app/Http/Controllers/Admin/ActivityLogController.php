<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListFilterRequest;
use App\Models\ActivityLog;
use App\Services\ActivityLogService;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function __construct(private ActivityLogService $logService) {}

    public function index(ListFilterRequest $request): View
    {
        $filters = $this->logService->filters($request->validated());
        $groups = ActivityLog::groups();
        $allowed = $groups[$filters['group']]['actions'];

        return view('admin.activity-log.index', [
            ...$filters,
            ...$this->logService->dateOptions($filters['from'], $filters['to']),
            'logs' => $this->logService->paginate($filters)->withQueryString(),
            'groups' => $groups,
            'counts' => $this->logService->groupCounts($filters),
            'menus' => $groups[$filters['group']]['menus'] ?? ActivityLog::menus(),
            'actions' => $allowed === null ? ActivityLog::actions() : array_intersect_key(ActivityLog::actions(), array_flip($allowed)),
        ]);
    }
}
