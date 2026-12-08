@php
    $filtered = $search !== '' || $menu || $action || $from || $to;
    $isDefault = $group === \App\Models\ActivityLog::DEFAULT_GROUP;
    // Tab menyimpan pencarian dan tanggal; penyaring menu/aksi dikosongkan karena pilihannya beda per jenis.
    $tabParams = fn (string $key) => array_filter([
        'jenis' => $key === \App\Models\ActivityLog::DEFAULT_GROUP ? null : $key,
        'q' => $search,
        'dari' => $from,
        'sampai' => $to,
    ], fn ($value) => filled($value));
    $showMenu = $groups[$group]['menus'] !== [];
@endphp

@extends('layouts.app')

@section('header')
        <x-admin.page-header title="Riwayat Aktivitas">Catatan perubahan konten dan akses akun admin di dashboard, beserta waktunya.</x-admin.page-header>
@endsection

@section('content')
    <div class="rounded-sm border border-gray-200 bg-white shadow-sm">
        {{-- Jenis catatan: perubahan konten (awal), akses akun, atau semua --}}
        <nav class="flex flex-wrap gap-1 border-b border-gray-200 bg-white px-3" aria-label="Jenis catatan">
            @foreach ($groups as $key => $item)
                @php($active = $group === $key)

                <a
                    href="{{ route('admin.activity-log.index', $tabParams($key)) }}"
                    @if ($active) aria-current="page" @endif
                    @class([
                        '-mb-px inline-flex items-center gap-2 whitespace-nowrap border-b-2 px-3 py-3 text-sm transition-colors',
                        'border-primary font-semibold text-gray-900' => $active,
                        'border-transparent font-medium text-gray-500 hover:text-gray-800' => ! $active,
                    ])
                >
                    {{ $item['label'] }}
                    <span class="rounded-sm bg-gray-100 px-1.5 py-0.5 text-[11px] font-semibold text-gray-700">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('admin.activity-log.index') }}" class="admin-filterbar">
            @unless ($isDefault)
                <input type="hidden" name="jenis" value="{{ $group }}">
            @endunless

            @if ($showMenu)
                <x-ui.select name="menu" class="w-full sm:w-48" onchange="this.form.submit()" aria-label="Filter menu">
                    <option value="">Semua menu</option>
                    @foreach ($menus as $item)
                        <option value="{{ $item }}" @selected($menu === $item)>{{ $item }}</option>
                    @endforeach
                </x-ui.select>
            @endif

            <x-ui.select name="action" class="w-full sm:w-44" onchange="this.form.submit()" aria-label="Filter aksi">
                <option value="">Semua aksi</option>
                @foreach ($actions as $key => [$label])
                    <option value="{{ $key }}" @selected($action === $key)>{{ $label }}</option>
                @endforeach
            </x-ui.select>

            <x-admin.search :value="$search" placeholder="Cari nama item atau admin..." />

            <x-ui.button variant="secondary" type="submit">Cari</x-ui.button>

            <x-admin.date-filter :from="$from" :to="$to" :presets="$presets" :today="$today" :range-label="$rangeLabel" />

            <div class="flex items-center gap-2 sm:ml-auto">
                @if ($filtered)
                    <a href="{{ route('admin.activity-log.index', $isDefault ? [] : ['jenis' => $group]) }}" class="px-2 text-sm text-gray-500 hover:text-primary">Reset</a>
                @endif
                <span class="px-1 text-sm text-gray-500">{{ $logs->total() }} catatan</span>
            </div>
        </form>

        <div class="overflow-x-auto">
            <x-admin.table>
                <thead class="admin-thead">
                    <tr>
                        <th class="px-4 py-3">Tanggal &amp; jam</th>
                        <th class="px-4 py-3">Admin</th>
                        <th class="px-4 py-3">Aksi</th>
                        @if ($showMenu)
                            <th class="px-4 py-3">Menu</th>
                        @endif
                        <th class="px-4 py-3">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($logs as $log)
                        @php($time = $log->created_at->copy()->timezone(config('app.timezone'))->locale('id'))
                        <tr class="transition hover:bg-gray-50">
                            <td class="whitespace-nowrap px-4 py-3 text-center">
                                <p class="font-medium text-gray-900">{{ $time->translatedFormat('d M Y') }}</p>
                                <p class="mt-0.5 text-xs tabular-nums text-gray-500">{{ $time->format('H:i:s') }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-center text-gray-700">{{ $log->user_name }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-sm px-2 py-0.5 text-xs font-medium {{ $log->actionClass() }}">
                                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $log->actionIcon() }}"/></svg>
                                    {{ $log->actionLabel() }}
                                </span>
                            </td>
                            @if ($showMenu)
                                <td class="px-4 py-3 text-center">
                                    <span class="admin-pill">{{ $log->menu }}</span>
                                </td>
                            @endif
                            <td class="min-w-64 px-4 py-3 text-center text-gray-700">
                                @php([$main, $note] = $log->detailLines())
                                <p>{{ $main }}</p>
                                @if ($note)
                                    <p class="mt-0.5 text-xs text-gray-500">{{ $note }}</p>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $showMenu ? 5 : 4 }}" class="px-4 py-12 text-center text-gray-500">
                                @if ($filtered)
                                    Tidak ada catatan yang cocok dengan penyaringan ini.
                                @elseif ($group === 'konten')
                                    Belum ada perubahan konten yang tercatat.
                                @elseif ($group === 'akses')
                                    Belum ada catatan akses akun.
                                @else
                                    Belum ada aktivitas yang tercatat.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </x-admin.table>
        </div>

        @if ($logs->hasPages())
            <div class="border-t border-gray-200 bg-gray-50 px-4 py-3">
                {{ $logs->links('pagination.admin', ['label' => 'catatan']) }}
            </div>
        @endif
    </div>
@endsection
