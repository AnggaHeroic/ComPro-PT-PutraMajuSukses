<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\RedirectHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListFilterRequest;
use App\Http\Requests\Admin\ReorderActivitiesRequest;
use App\Http\Requests\Admin\StoreBusinessActivityRequest;
use App\Http\Requests\Admin\UpdateBusinessActivityRequest;
use App\Models\BusinessActivity;
use App\Services\BusinessActivityService;
use App\Services\ServiceCategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class BusinessActivityController extends Controller
{
    private const NON_COLUMN_FIELDS = ['image', 'remove_image', 'status'];

    public function __construct(
        private BusinessActivityService $activityService,
        private ServiceCategoryService $categoryService,
    ) {}

    public function index(ListFilterRequest $request): View
    {
        $search = (string) $request->validated('q');
        $categoryId = $request->validated('category');
        $status = $request->validated('status');

        // Mode atur urutan hanya tanpa pencarian/filter status agar urutan per kategori utuh.
        $reorder = $request->boolean('reorder') && $search === '' && $status === null;

        $activities = $reorder
            ? $this->activityService->all($categoryId)
            : $this->activityService->paginate($search, $categoryId, $status)->withQueryString();

        return view('admin.activities.index', [
            'activities' => $activities,
            'positions' => $reorder ? $this->activityService->positions($activities) : [],
            'categories' => $this->categoryService->options(),
            'counts' => $this->activityService->statusCounts($categoryId),
            'search' => $search,
            'categoryId' => $categoryId,
            'status' => $status,
            'reorder' => $reorder,
        ]);
    }

    public function create(Request $request): View
    {
        $categoryId = $request->integer('category') ?: null;

        return view('admin.activities.create', [
            'activity' => new BusinessActivity([
                'service_category_id' => $categoryId,
                'sort_order' => $categoryId ? $this->activityService->nextOrder($categoryId) : 1,
                'is_published' => true,
            ]),
            'categories' => $this->categoryService->options(),
        ]);
    }

    public function store(StoreBusinessActivityRequest $request): RedirectResponse
    {
        try {
            $activity = $this->activityService->store(
                $request->safe()->except(self::NON_COLUMN_FIELDS),
                $request->file('image'),
            );
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return RedirectHelper::failure('Gagal menyimpan aktivitas.', true);
        }

        return RedirectHelper::afterSave('admin.activities.index', $activity->is_published, 'Aktivitas berhasil ditambahkan.', ['category' => $activity->service_category_id]);
    }

    public function edit(BusinessActivity $activity): View
    {
        return view('admin.activities.edit', [
            'activity' => $activity,
            'categories' => $this->categoryService->options(),
        ]);
    }

    public function update(UpdateBusinessActivityRequest $request, BusinessActivity $activity): RedirectResponse
    {
        try {
            $this->activityService->update(
                $activity,
                $request->safe()->except(self::NON_COLUMN_FIELDS),
                $request->file('image'),
                $request->boolean('remove_image'),
            );
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return RedirectHelper::failure('Gagal memperbarui aktivitas.', true);
        }

        return RedirectHelper::afterSave('admin.activities.index', $activity->is_published, 'Aktivitas berhasil diperbarui.', ['category' => $activity->service_category_id]);
    }

    public function destroy(BusinessActivity $activity): RedirectResponse
    {
        $categoryId = $activity->service_category_id;

        try {
            $this->activityService->delete($activity);
        } catch (Throwable $e) {
            report($e);

            return RedirectHelper::failure('Gagal menghapus aktivitas.');
        }

        return RedirectHelper::success('admin.activities.index', 'Aktivitas berhasil dihapus.', ['category' => $categoryId]);
    }

    public function reorder(ReorderActivitiesRequest $request): RedirectResponse
    {
        $params = array_filter(['category' => $request->validated('category')]);

        try {
            $this->activityService->reorder($request->validated('orders'));
        } catch (ValidationException $e) {
            return RedirectHelper::failureTo('admin.activities.index', $e->validator->errors()->first(), $params);
        } catch (Throwable $e) {
            report($e);

            return RedirectHelper::failure('Gagal menyimpan urutan aktivitas.');
        }

        return RedirectHelper::success('admin.activities.index', 'Urutan aktivitas disimpan.', $params);
    }
}
