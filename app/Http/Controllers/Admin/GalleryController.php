<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\RedirectHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListFilterRequest;
use App\Http\Requests\Admin\ReorderRequest;
use App\Http\Requests\Admin\StoreGalleryImagesRequest;
use App\Http\Requests\Admin\UpdateGalleryImageRequest;
use App\Models\ActivityImage;
use App\Models\BusinessActivity;
use App\Services\ActivityGalleryService;
use App\Services\BusinessActivityService;
use App\Services\ServiceCategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class GalleryController extends Controller
{
    public function __construct(
        private ActivityGalleryService $galleryService,
        private BusinessActivityService $activityService,
        private ServiceCategoryService $categoryService,
    ) {}

    public function index(ListFilterRequest $request): View
    {
        $search = (string) $request->validated('q');
        $categoryId = $request->validated('category');

        return view('admin.gallery.index', [
            'activities' => $this->activityService->paginate($search, $categoryId, null)->withQueryString(),
            'categories' => $this->categoryService->options(),
            'search' => $search,
            'categoryId' => $categoryId,
        ]);
    }

    public function show(BusinessActivity $activity): View
    {
        $activity->load(['category', 'images']);

        return view('admin.gallery.show', [
            'activity' => $activity,
            'images' => $activity->images,
            'publicUrl' => $activity->is_published && $activity->category->is_published
                ? route('services.detail', [$activity->category->slug, $activity->slug])
                : null,
            'maxPerActivity' => (int) config('images.gallery_max_per_activity'),
            'maxPerUpload' => (int) config('images.gallery_max_per_upload'),
        ]);
    }

    public function store(StoreGalleryImagesRequest $request, BusinessActivity $activity): RedirectResponse
    {
        try {
            $count = $this->galleryService->store($activity, $request->file('images'));
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return RedirectHelper::failure('Gagal mengunggah foto.');
        }

        return RedirectHelper::success('admin.gallery.show', $count.' foto berhasil ditambahkan.', ['activity' => $activity]);
    }

    public function update(UpdateGalleryImageRequest $request, BusinessActivity $activity, ActivityImage $image): RedirectResponse
    {
        abort_unless($image->business_activity_id === $activity->id, 404);

        try {
            $this->galleryService->update($activity, $image, $request->validated('caption'), $request->file('image'));
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return RedirectHelper::failure('Gagal memperbarui foto.', true);
        }

        return RedirectHelper::success('admin.gallery.show', 'Foto berhasil diperbarui.', ['activity' => $activity]);
    }

    public function destroy(BusinessActivity $activity, ActivityImage $image): RedirectResponse
    {
        abort_unless($image->business_activity_id === $activity->id, 404);

        try {
            $this->galleryService->delete($activity, $image);
        } catch (Throwable $e) {
            report($e);

            return RedirectHelper::failure('Gagal menghapus foto.');
        }

        return RedirectHelper::success('admin.gallery.show', 'Foto berhasil dihapus.', ['activity' => $activity]);
    }

    public function reorder(ReorderRequest $request, BusinessActivity $activity): RedirectResponse
    {
        try {
            $this->galleryService->reorder($activity, $request->validated('order'));
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return RedirectHelper::failure('Gagal menyimpan urutan foto.');
        }

        return RedirectHelper::success('admin.gallery.show', 'Urutan foto disimpan.', ['activity' => $activity]);
    }
}
