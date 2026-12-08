<?php

namespace App\Services;

use App\Helpers\OrderHelper;
use App\Helpers\UploadHelper;
use App\Models\ActivityImage;
use App\Models\ActivityLog;
use App\Models\BusinessActivity;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class ActivityGalleryService
{
    private const DIRECTORY = 'activities/gallery';

    public function __construct(private ImageCleanupService $images, private ActivityLogService $logs) {}

    /**
     * Semua-atau-tidak-sama-sekali: bila satu file gagal, file yang sudah tersimpan dibersihkan.
     *
     * @param  array<int, UploadedFile>  $files
     */
    public function store(BusinessActivity $activity, array $files): int
    {
        $this->ensureCapacity($activity, count($files));
        $paths = [];

        try {
            foreach ($files as $file) {
                $paths[] = UploadHelper::storeOrInvalid(
                    $file,
                    self::DIRECTORY,
                    'images',
                    'Salah satu file tidak dapat diproses. Gunakan file JPG, PNG, atau WebP yang valid. Tidak ada foto yang disimpan.',
                );
            }

            DB::transaction(function () use ($activity, $paths) {
                $order = (int) $activity->images()->max('sort_order');

                foreach ($paths as $index => $path) {
                    $activity->images()->create(['image_path' => $path, 'sort_order' => $order + $index + 1]);
                }
            });
        } catch (Throwable $e) {
            array_map($this->images->release(...), $paths);

            throw $e;
        }

        $this->log(ActivityLog::ACTION_CREATED, $activity, ['count' => count($paths)]);

        return count($paths);
    }

    public function update(BusinessActivity $activity, ActivityImage $image, ?string $caption, ?UploadedFile $file = null): void
    {
        $data = ['caption' => $caption];
        $oldPath = $image->image_path;
        $newPath = $file ? UploadHelper::storeOrInvalid(
            $file,
            self::DIRECTORY,
            'image',
            'Foto pengganti tidak dapat diproses. Gunakan file JPG, PNG, atau WebP yang valid.',
            errorBag: 'image'.$image->id,
        ) : null;

        if ($newPath !== null) {
            $data['image_path'] = $newPath;
        }

        try {
            $image->update($data);
        } catch (Throwable $e) {
            $this->images->release($newPath);

            throw $e;
        }

        if ($newPath !== null) {
            $this->images->release($oldPath);
        }

        $changed = array_values(array_intersect_key(['caption' => 'Deskripsi', 'image_path' => 'Foto'], $image->getChanges()));

        if ($changed !== []) {
            $this->log(ActivityLog::ACTION_UPDATED, $activity, ['fields' => $changed]);
        }
    }

    public function delete(BusinessActivity $activity, ActivityImage $image): void
    {
        $path = $image->image_path;
        $image->delete();
        $this->images->release($path);

        $this->log(ActivityLog::ACTION_DELETED, $activity, ['count' => 1]);
    }

    /** @param array<int, int|string> $order */
    public function reorder(BusinessActivity $activity, array $order): void
    {
        OrderHelper::apply($activity->images(), $order, 'foto');

        $this->log(ActivityLog::ACTION_REORDERED, $activity);
    }

    private function ensureCapacity(BusinessActivity $activity, int $incoming): void
    {
        $max = (int) config('images.gallery_max_per_activity');
        $current = $activity->images()->count();

        if ($current + $incoming > $max) {
            throw ValidationException::withMessages([
                'images' => "Galeri maksimal {$max} foto. Saat ini sudah ada {$current} foto, sisa kapasitas ".max(0, $max - $current).' foto.',
            ]);
        }
    }

    private function log(string $action, BusinessActivity $activity, ?array $changes = null): void
    {
        $this->logs->record($action, ActivityImage::class, $activity->id, $activity->name, $changes);
    }
}
