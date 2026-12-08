<?php

namespace App\Services;

use App\Exceptions\ActionBlockedException;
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
use Throwable;

class ServiceCategoryService
{
    /** Ikon tampil kecil, jadi tidak perlu disimpan selebar foto. */
    private const ICON_MAX_WIDTH = 256;

    public function __construct(private ImageCleanupService $images, private ActivityLogService $logs) {}

    public function paginate(string $search, ?string $status, int $perPage = 15): LengthAwarePaginator
    {
        return $this->filtered($search, $status)->paginate($perPage);
    }

    /** Tanpa paginasi, karena mode atur urutan membutuhkan semua baris. */
    public function all(): Collection
    {
        return $this->filtered('', null)->get();
    }

    public function options(): Collection
    {
        return ServiceCategory::ordered()->get(['id', 'name']);
    }

    public function published(): Collection
    {
        return ServiceCategory::published()->ordered()->get();
    }

    public function findPublished(string $slug): ServiceCategory
    {
        return ServiceCategory::published()->where('slug', $slug)->firstOrFail();
    }

    public function findPublishedWithActivities(string $slug): ServiceCategory
    {
        return $this->findPublished($slug)->load(['activities' => fn ($query) => $query->published()]);
    }

    public function findPublishedActivity(ServiceCategory $category, string $slug): BusinessActivity
    {
        return $category->activities()->published()->where('slug', $slug)->with('images')->firstOrFail();
    }

    /** Dipakai navbar, footer, dan beranda. */
    public function navigation(): Collection
    {
        return ServiceCategory::published()->ordered()->get(['id', 'name', 'slug', 'description', 'icon', 'icon_image_path']);
    }

    public function draftCount(): int
    {
        return ServiceCategory::where('is_published', false)->count();
    }

    /** @return array{total: int, published: int, draft: int} */
    public function statusCounts(): array
    {
        return StatusHelper::counts(ServiceCategory::query());
    }

    public function nextOrder(): int
    {
        return (int) ServiceCategory::max('sort_order') + 1;
    }

    public function store(array $data, ?UploadedFile $image = null, ?UploadedFile $iconImage = null): ServiceCategory
    {
        [$path, $iconPath] = $this->storeImages($image, $iconImage);

        try {
            return ServiceCategory::create([
                ...$this->withSlug($data),
                'sort_order' => $this->nextOrder(),
                'image_path' => $path,
                'icon_image_path' => $iconPath,
            ]);
        } catch (Throwable $e) {
            $this->release($path, $iconPath);
            throw $e;
        }
    }

    public function update(
        ServiceCategory $category,
        array $data,
        ?UploadedFile $image = null,
        ?UploadedFile $iconImage = null,
        bool $removeImage = false,
        bool $removeIconImage = false,
    ): ServiceCategory {
        $oldPath = $category->image_path;
        $oldIconPath = $category->icon_image_path;
        [$newPath, $newIconPath] = $this->storeImages($image, $iconImage);

        if ($newPath !== null || $removeImage) {
            $data['image_path'] = $newPath;
        }

        if ($newIconPath !== null || $removeIconImage) {
            $data['icon_image_path'] = $newIconPath;
        }

        try {
            $category->update($this->withSlug($data, $category));
        } catch (Throwable $e) {
            $this->release($newPath, $newIconPath);
            throw $e;
        }

        // File lama dilepas hanya setelah database berhasil.
        $this->release(
            array_key_exists('image_path', $data) ? $oldPath : null,
            array_key_exists('icon_image_path', $data) ? $oldIconPath : null,
        );

        return $category;
    }

    /** @throws ActionBlockedException bila kategori masih memiliki aktivitas */
    public function delete(ServiceCategory $category): void
    {
        $count = $category->activities()->count();

        if ($count > 0) {
            throw new ActionBlockedException("Kategori \"{$category->name}\" masih memiliki {$count} aktivitas. Pindahkan atau hapus aktivitasnya terlebih dahulu.");
        }

        $category->delete();
        $this->release($category->image_path, $category->icon_image_path);
    }

    /** @param array<int, int|string> $order */
    public function reorder(array $order): void
    {
        OrderHelper::apply(ServiceCategory::query(), $order, 'kategori');

        $this->logs->record(ActivityLog::ACTION_REORDERED, ServiceCategory::class);
    }

    private function filtered(string $search, ?string $status): Builder
    {
        return ServiceCategory::query()
            ->tap(fn (Builder $query) => StatusHelper::apply($query, $status))
            ->withCount('activities')
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($search) {
                $query->where('name', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%");
            }))
            ->ordered();
    }

    /** Slug dibuat dari nama saat diterbitkan. Draft tidak memilikinya; slug yang sudah ada dipertahankan. */
    private function withSlug(array $data, ?ServiceCategory $category = null): array
    {
        $published = $data['is_published'] ?? $category?->is_published;
        $slug = array_key_exists('slug', $data) ? $data['slug'] : $category?->slug;

        if (! $published || filled($slug)) {
            return $data;
        }

        $taken = fn (string $candidate) => ServiceCategory::where('slug', $candidate)
            ->when($category, fn (Builder $query) => $query->whereKeyNot($category->getKey()))
            ->exists();

        return [...$data, 'slug' => SlugHelper::unique((string) ($data['name'] ?? $category?->name), $taken, 120)];
    }

    /** @return array{0: ?string, 1: ?string} */
    private function storeImages(?UploadedFile $image, ?UploadedFile $iconImage): array
    {
        $path = $image ? UploadHelper::storeOrInvalid($image, 'categories') : null;

        try {
            $iconPath = $iconImage
                ? UploadHelper::storeOrInvalid($iconImage, 'category-icons', 'icon_image', maxWidth: self::ICON_MAX_WIDTH)
                : null;
        } catch (Throwable $e) {
            $this->release($path);
            throw $e;
        }

        return [$path, $iconPath];
    }

    private function release(?string ...$paths): void
    {
        foreach ($paths as $path) {
            $this->images->release($path);
        }
    }
}
