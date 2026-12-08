@extends('layouts.app')

@section('header')
        <x-admin.page-header title="Aktivitas Usaha">Kelola aktivitas usaha di setiap kategori.</x-admin.page-header>
@endsection

@section('content')
    @php
        $filtered = $search !== '' || $status;
        $total = $reorder ? $activities->count() : $activities->total();
        $categoryParam = array_filter(['category' => $categoryId]);
    @endphp

    <div
        class="overflow-hidden rounded border border-gray-200 bg-white shadow-sm"
        @if ($reorder) x-data="reorderList" data-unsaved-scope @endif
    >
        @if ($reorder)
            <form x-ref="form" method="POST" action="{{ route('admin.activities.reorder') }}" class="hidden">
                @csrf
                @method('PUT')
                @if ($categoryId)
                    <input type="hidden" name="category" value="{{ $categoryId }}">
                @endif
                <div x-ref="fields"></div>
            </form>
            {{-- Mode atur urutan: urutan berlaku di dalam kategori masing-masing --}}
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-gray-200 bg-primary-light/60 px-4 py-3">
                <x-admin.reorder-toggle :active="true" :href="route('admin.activities.index', $categoryParam)" data-unsaved-skip @click.prevent="cancel($el.href)" />

                <p class="text-sm text-gray-600">Seret baris atau pakai tombol panah untuk mengubah urutan di dalam kategorinya. Perubahan baru disimpan saat Anda menekan Selesai.</p>

                <x-admin.reorder-status />

                <div class="ml-auto flex items-center gap-2">
                    <x-ui.button variant="secondary" :href="route('admin.activities.index', $categoryParam)" data-unsaved-skip @click.prevent="cancel($el.href)">Batal</x-ui.button>
                    <x-ui.button variant="secondary" :href="route('admin.activities.index', $categoryParam)" @click.prevent="finish($el.href)">Selesai</x-ui.button>
                </div>
            </div>
        @else
            <x-admin.status-tabs :current="$status" :counts="$counts" route="admin.activities.index" :params="request()->only(['q', 'category'])" />

            <form method="GET" action="{{ route('admin.activities.index') }}" class="admin-filterbar">
                @if ($status)
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif

                <x-ui.select name="category" class="w-full sm:w-56" onchange="this.form.submit()" aria-label="Filter kategori">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($categoryId === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </x-ui.select>

                <x-admin.search :value="$search" placeholder="Cari nama atau alamat URL..." />

                <x-ui.button variant="secondary" type="submit">Cari</x-ui.button>

                {{-- Jumlah data: baris sendiri di bawah pencarian pada mobile --}}
                <div class="flex w-full items-center gap-2 sm:w-auto">
                    @if ($filtered || $categoryId)
                        <a href="{{ route('admin.activities.index') }}" class="px-2 text-sm text-gray-500 hover:text-primary">Reset</a>
                    @endif
                    <span class="px-1 text-sm text-gray-500">{{ $total }} aktivitas</span>
                </div>

                <div class="flex w-full items-center justify-between gap-4 sm:ml-auto sm:w-auto sm:justify-start">
                    <x-admin.reorder-toggle
                        :href="route('admin.activities.index', $categoryParam + ['reorder' => 1])"
                        :disabled="$filtered || $total < 2"
                        :reason="$filtered ? 'Hapus pencarian atau filter status untuk mengatur urutan.' : 'Perlu minimal dua aktivitas.'"
                    />

                    <x-ui.button :href="route('admin.activities.create', $categoryParam)">+ Tambah Aktivitas</x-ui.button>
                </div>
            </form>
        @endif

        <div class="overflow-x-auto">
            <x-admin.table>
                <thead class="admin-thead">
                    <tr>
                        @if ($reorder)
                            <th class="px-4 py-3">Pindah</th>
                            <th class="px-4 py-3">No.</th>
                        @endif
                        <th class="px-4 py-3">Aktivitas</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Galeri</th>
                        <th class="px-4 py-3">Status</th>
                        @unless ($reorder)
                            <th class="px-4 py-3">Aksi</th>
                        @endunless
                    </tr>
                </thead>
                <tbody
                    @class(['divide-y divide-gray-100', 'select-none' => $reorder])
                    @if ($reorder) x-ref="body" @pointerdown="down($event)" @pointermove="drag($event)" @pointerup="drop($event)" @pointercancel="drop($event)" @endif
                >
                    @forelse ($activities as $activity)
                        <tr
                            @class([
                                'transition',
                                'hover:bg-gray-50' => ! $reorder,
                                'bg-white hover:bg-primary-light/40' => $reorder,
                                'border-t-4 border-gray-200' => $reorder && ! $loop->first && $positions[$activity->id] === 1,
                            ])
                            @if ($reorder)
                                data-id="{{ $activity->id }}"
                                data-group="{{ $activity->service_category_id }}"
                            @endif
                        >
                            @if ($reorder)
                                <td class="px-4 py-3 text-center">
                                    <x-admin.reorder-handle :label="$activity->name" />
                                </td>
                                <td class="px-4 py-3 text-center text-gray-500" data-position>{{ $positions[$activity->id] }}</td>
                            @endif
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="admin-thumb">
                                        @if ($activity->image_url)
                                            <img src="{{ $activity->image_url }}" alt="" class="h-full w-full object-cover" loading="lazy">
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <p class="max-w-md font-medium leading-snug text-gray-900">{{ $activity->name }}</p>
                                        <p class="mt-0.5 text-xs text-gray-500">
                                            @if ($activity->slug)<span class="font-mono">{{ $activity->slug }}</span>@else<span class="italic">Belum ada URL (draft)</span>@endif
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="admin-pill">{{ $activity->category->name }}</span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <a href="{{ route('admin.gallery.show', $activity) }}" class="inline-flex items-center gap-1 text-xs font-semibold {{ $activity->images_count > 0 ? 'text-primary-dark' : 'text-gray-400' }} hover:text-primary" title="Kelola galeri">
                                    <x-ui.icon name="image" class="h-3.5 w-3.5" />
                                    {{ $activity->images_count }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($activity->is_published)
                                    <x-ui.badge>Terbit</x-ui.badge>
                                @else
                                    <x-ui.badge variant="warning">Draft</x-ui.badge>
                                @endif
                            </td>
                            @unless ($reorder)
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-center gap-2">
                                        <x-ui.button variant="dark" size="xs" href="{{ route('admin.activities.edit', $activity) }}">Edit</x-ui.button>
                                        <x-ui.confirm-delete :action="route('admin.activities.destroy', $activity)" title="Hapus aktivitas?" :message="'Aktivitas &quot;'.$activity->name.'&quot; beserta galerinya akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.'" />
                                    </div>
                                </td>
                            @endunless
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-14 text-center text-gray-500">
                                @if ($search !== '' || $categoryId || $status)
                                    Tidak ada aktivitas yang cocok dengan filter.
                                @else
                                    Belum ada aktivitas. <a href="{{ route('admin.activities.create') }}" class="font-medium text-primary hover:underline">Tambah aktivitas pertama</a>.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </x-admin.table>
        </div>

        @if (! $reorder && $activities->hasPages())
            <div class="border-t border-gray-200 bg-gray-50 px-4 py-3">
                {{ $activities->links('pagination.admin', ['label' => 'aktivitas']) }}
            </div>
        @endif
    </div>
@endsection
