<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use App\Services\ActivityLogService;
use Illuminate\Database\Eloquent\Model;

/**
 * Mencatat tambah, ubah, dan hapus ke riwayat aktivitas. Hanya perubahan oleh admin yang login
 * yang dicatat (seeder dan tinker tidak). Update massal lewat query builder tidak memicu event.
 */
trait LogsActivity
{
    /** @return array<string, string> kolom => label pada keterangan "yang diubah" */
    abstract public function activityFieldLabels(): array;

    /** @return array<string, string> keterangan tambahan untuk event created/deleted */
    public function activityContext(string $event): array
    {
        return [];
    }

    public static function bootLogsActivity(): void
    {
        static::created(fn (Model $model) => static::logActivity($model, ActivityLog::ACTION_CREATED));
        static::updated(fn (Model $model) => static::logActivity($model, ActivityLog::ACTION_UPDATED));
        static::deleted(fn (Model $model) => static::logActivity($model, ActivityLog::ACTION_DELETED));
    }

    protected static function logActivity(Model $model, string $action): void
    {
        if (! auth()->check()) {
            return;
        }

        if ($action === ActivityLog::ACTION_UPDATED) {
            $fields = array_values(array_intersect_key($model->activityFieldLabels(), $model->getChanges()));

            if ($fields === []) {
                return;
            }

            $changes = ['fields' => $fields];
        } else {
            $changes = $model->activityContext($action) ?: null;
        }

        app(ActivityLogService::class)->record($action, $model::class, $model->getKey(), $model->name, $changes);
    }
}
