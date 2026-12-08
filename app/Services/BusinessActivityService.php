<?php

namespace App\Services;

use App\Helpers\OrderHelper;
use App\Helpers\SlugHelper;
use App\Helpers\StatusHelper;
use App\Helpers\UploadHelper;
use App\Models\ActivityLog;
use App\Models\BusinessActivity;
use App\Models\ServiceCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class BusinessActivityService
{
    public function __construct(private ImageCleanupService $images, private ActivityLogService $logs) {}

    public function paginate(string $search, ?int $categoryId, ?string $status, int $perPage = 15): LengthAwarePaginator
    {
        return $this->filtered($search, $categoryId, $status)->paginate($perPage);
    }

    /** Tanpa paginasi, karena mode atur urutan membutuhkan semua baris. */
    public function all(?int $categoryId): Collection
    {
        return $this->filtered('', $categoryId, null)->get();
    }

    /** @return array{total: int, published: int, draft: int} */
    public function statusCounts(?int $categoryId): array
    {
        return StatusHelper::counts($this->inCategory(BusinessActivity::query(), $categoryId));
    }

    public function draftCount(): int
    {
        return BusinessActivity::where('is_published', false)->count();
    }

    public function nextOrder(int $categoryId): int
    {
        return (int) BusinessActivity::where('service_category_id', $categoryId)->max('sort_order') + 1;
    }

    public function store(array $data, ?UploadedFile $image = null): BusinessActivity
    {
        $path = $image ? UploadHelper::storeOrInvalid($image, 'activities') : null;

        try {
            return BusinessActivity::create([
                ...$this->withSlug($data),
                'sort_order' => $this->nextOrder((int) $data['service_category_id']),
                'image_path' => $path,
            ]);
        } catch (Throwable $e) {
            $this->images->release($path);
            throw $e;
        }
    }

    public function update(BusinessActivity $activity, array $data, ?UploadedFile $image = null, bool $removeImage = false): BusinessActivity
    {
        $oldPath = $activity->image_path;
        $newPath = $image ? UploadHelper::storeOrInvalid($image, 'activities') : null;

        if ((int) $data['service_category_id'] !== $activity->service_category_id) {
            $data['sort_order'] = $this->nextOrder((int) $data['service_category_id']);
        }

        if ($newPath !== null || $removeImage) {
            $data['image_path'] = $newPath;
        }

        try {
            $activity->update($this->withSlug($data, $activity));
        } catch (Throwable $e) {
            $this->images->release($newPath);
            throw $e;
        }

        if (array_key_exists('image_path', $data)) {
            $this->images->release($oldPath);
        }

        return $activity;
    }

    public function delete(BusinessActivity $activity): void
    {
        // Baris galeri ikut terhapus oleh database (cascade); file fisiknya dibersihkan di sini.
        $paths = $activity->images()->pluck('image_path')->push($activity->image_path)->all();

        $activity->delete();

        foreach ($paths as $path) {
            $this->images->release($path);
        }
    }

    /** @param array<int|string, array<int, int|string>> $orders id kategori => id aktivitas sesuai urutan baru */
    public function reorder(array $orders): void
    {
        DB::transaction(function () use ($orders) {
            foreach ($orders as $categoryId => $order) {
                $category = ServiceCategory::find($categoryId)
                    ?? throw ValidationException::withMessages(['orders' => 'Kategori tidak ditemukan.']);

                OrderHelper::apply(BusinessActivity::where('service_category_id', $category->id), $order, 'aktivitas');

                $this->logs->record(ActivityLog::ACTION_REORDERED, BusinessActivity::class, 0, $category->name);
            }
        });
    }

    /** @return array<int, int> id aktivitas => nomor urut di dalam kategorinya */
    public function positions(iterable $activities): array
    {
        $positions = $counts = [];

        foreach ($activities as $activity) {
            $category = $activity->service_category_id;
            $counts[$category] = ($counts[$category] ?? 0) + 1;
            $positions[$activity->id] = $counts[$category];
        }

        return $positions;
    }

    /**
     * Slug dibuat dari nama saat diterbitkan dan unik di dalam kategorinya. Slug lama dipertahankan
     * kecuali bentrok setelah aktivitas dipindah kategori.
     */
    private function withSlug(array $data, ?BusinessActivity $activity = null): array
    {
        if (! ($data['is_published'] ?? $activity?->is_published)) {
            return $data;
        }

        $categoryId = (int) ($data['service_category_id'] ?? $activity?->service_category_id);
        $slug = array_key_exists('slug', $data) ? $data['slug'] : $activity?->slug;
        $taken = fn (string $candidate) => BusinessActivity::where('service_category_id', $categoryId)
            ->where('slug', $candidate)
            ->when($activity, fn (Builder $query) => $query->whereKeyNot($activity->getKey()))
            ->exists();
        $moved = $activity && $categoryId !== $activity->service_category_id;

        if (filled($slug) && ! ($moved && $taken($slug))) {
            return $data;
        }

        return [...$data, 'slug' => SlugHelper::unique((string) ($data['name'] ?? $activity?->name), $taken, 150)];
    }

    private function filtered(string $search, ?int $categoryId, ?string $status): Builder
    {
        return $this->inCategory(BusinessActivity::query(), $categoryId)
            ->tap(fn (Builder $query) => StatusHelper::apply($query, $status))
            ->with('category:id,name,slug')
            ->withCount('images')
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            }))
            ->orderBy('service_category_id')
            ->ordered();
    }

    private function inCategory(Builder $query, ?int $categoryId): Builder
    {
        return $query->when($categoryId, fn (Builder $query) => $query->where('service_category_id', $categoryId));
    }
}
