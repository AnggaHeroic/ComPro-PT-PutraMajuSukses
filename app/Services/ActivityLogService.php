<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\PageContent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Throwable;

class ActivityLogService
{
    /**
     * Tambah, ubah, dan hapus data biasa sudah dicatat trait LogsActivity; panggil ini untuk aksi lain.
     * Gagal mencatat tidak boleh menggagalkan aksi yang sebenarnya, jadi kesalahan hanya dilaporkan.
     *
     * @param  array<string, mixed>|null  $changes
     */
    public function record(string $action, string $subjectType, int $subjectId = 0, ?string $label = null, ?array $changes = null, ?User $user = null): void
    {
        try {
            $user ??= auth()->user();

            ActivityLog::create([
                'user_id' => $user?->getKey(),
                'user_name' => mb_substr((string) ($user->name ?? 'Sistem'), 0, 120),
                'action' => $action,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'subject_label' => $label === null ? null : mb_substr($label, 0, 255),
                'changes' => $changes,
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Menentukan tab yang dibuka, membuang penyaring di luar tab itu, dan menukar tanggal yang terbalik.
     *
     * @param  array<string, mixed>  $input
     * @return array{group: string, menu: ?string, action: ?string, from: ?string, to: ?string, search: string}
     */
    public function filters(array $input): array
    {
        $menu = $input['menu'] ?? null;
        $action = $input['action'] ?? null;
        $group = $this->group($input['jenis'] ?? null, $menu, $action);
        $definition = ActivityLog::groups()[$group];
        $from = $input['dari'] ?? null;
        $to = $input['sampai'] ?? null;

        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [
            'group' => $group,
            'menu' => $menu && ($definition['menus'] === null || in_array($menu, $definition['menus'], true)) ? $menu : null,
            'action' => $action && ($definition['actions'] === null || in_array($action, $definition['actions'], true)) ? $action : null,
            'from' => $from,
            'to' => $to,
            'search' => (string) ($input['q'] ?? ''),
        ];
    }

    /**
     * Pintasan dan label rentang untuk pemilih tanggal.
     *
     * @return array{today: string, presets: list<array{label: string, from: string, to: string}>, rangeLabel: ?string}
     */
    public function dateOptions(?string $from, ?string $to): array
    {
        $now = now()->timezone(config('app.timezone'));
        $today = $now->toDateString();
        $preset = fn (string $label, int $days) => ['label' => $label, 'from' => $now->copy()->subDays($days)->toDateString(), 'to' => $today];
        $format = fn (string $date) => Carbon::parse($date)->locale('id')->translatedFormat('d M Y');

        return [
            'today' => $today,
            'presets' => [$preset('Hari ini', 0), $preset('7 hari terakhir', 6), $preset('30 hari terakhir', 29)],
            'rangeLabel' => match (true) {
                $from && $to && $from === $to => $format($from),
                $from && $to => $format($from).' – '.$format($to),
                (bool) $from => 'Sejak '.$format($from),
                (bool) $to => 'Sampai '.$format($to),
                default => null,
            },
        ];
    }

    /** @return array<string, int> jumlah catatan per tab */
    public function groupCounts(array $filters): array
    {
        return array_map(
            fn (array $group) => $this->base($filters)
                ->when($group['actions'] !== null, fn (Builder $query) => $query->whereIn('action', $group['actions']))
                ->count(),
            ActivityLog::groups(),
        );
    }

    public function paginate(array $filters): LengthAwarePaginator
    {
        $actions = ActivityLog::groups()[$filters['group']]['actions'];

        return $this->base($filters)
            ->when($actions !== null, fn (Builder $query) => $query->whereIn('action', $actions))
            ->when($filters['menu'], fn (Builder $query, string $menu) => $query->where('subject_type', ActivityLog::SUBJECTS[$menu]))
            ->when($filters['action'], fn (Builder $query, string $action) => $query->where('action', $action))
            ->latest('created_at')
            ->latest('id')
            ->paginate(25);
    }

    /** @param  Model|string  $subject  model, atau "page:slug" untuk konten halaman */
    public function lastChange(Model|string $subject): ?ActivityLog
    {
        $query = $subject instanceof Model
            ? ActivityLog::where('subject_type', $subject::class)->where('subject_id', $subject->getKey())
            : ActivityLog::where('subject_type', PageContent::class)
                ->where('subject_id', config('page_contents.'.str($subject)->after('page:').'.id'));

        return $query
            ->whereIn('action', [ActivityLog::ACTION_CREATED, ActivityLog::ACTION_UPDATED, ActivityLog::ACTION_RESET])
            ->whereNull('changes->cleared')
            ->latest('created_at')
            ->latest('id')
            ->first();
    }

    /** Tanpa "jenis", tautan dengan menu/aksi tertentu membuka tab yang memuatnya. */
    private function group(?string $requested, ?string $menu, ?string $action): string
    {
        $groups = ActivityLog::groups();

        if ($requested !== null && isset($groups[$requested])) {
            return $requested;
        }

        foreach (['konten', 'akses'] as $key) {
            if ($action && in_array($action, $groups[$key]['actions'], true)) {
                return $key;
            }
        }

        foreach (['konten', 'akses'] as $key) {
            if ($menu && in_array($menu, $groups[$key]['owns'], true)) {
                return $key;
            }
        }

        return ActivityLog::DEFAULT_GROUP;
    }

    private function base(array $filters): Builder
    {
        $day = fn (string $date) => Carbon::createFromFormat('!Y-m-d', $date, config('app.timezone'));
        $search = $filters['search'];

        return ActivityLog::query()
            ->when($filters['from'], fn (Builder $query, string $from) => $query->where('created_at', '>=', $day($from)))
            ->when($filters['to'], fn (Builder $query, string $to) => $query->where('created_at', '<=', $day($to)->endOfDay()))
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($search) {
                $query->where('subject_label', 'like', "%{$search}%")->orWhere('user_name', 'like', "%{$search}%");
            }));
    }
}
