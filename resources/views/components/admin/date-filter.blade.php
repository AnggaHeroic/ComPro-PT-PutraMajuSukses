{{-- Props: from, to (Y-m-d atau null), presets, today, rangeLabel (dari ActivityLogService::dateOptions). Satu tombol ikon; panelnya berisi pintasan, rentang, atau satu hari. Dipakai di dalam form GET. --}}
@props(['from' => null, 'to' => null, 'presets', 'today', 'rangeLabel' => null])

<div
    class="relative"
    x-data="dateFilter(@js(['from' => $from ?? '', 'to' => $to ?? '', 'presets' => $presets, 'max' => $today]))"
    @keydown.escape="open = false"
    @click.outside="open = false"
>
    <input type="hidden" name="dari" :value="from">
    <input type="hidden" name="sampai" :value="to">

    <button
        type="button"
        @click="open = ! open"
        :aria-expanded="open"
        aria-haspopup="dialog"
        title="Filter tanggal"
        aria-label="Filter tanggal{{ $rangeLabel ? ': '.$rangeLabel : '' }}"
        @class([
            'inline-flex items-center gap-2 rounded border px-3 py-2.5 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-1',
            'border-primary bg-red-50 text-primary' => ($from || $to),
            'border-gray-300 bg-white text-gray-700 hover:bg-gray-50' => ! ($from || $to),
        ])
    >
        <x-ui.icon name="calendar" class="h-[18px] w-[18px] shrink-0" />
        @if ($rangeLabel)
            <span class="whitespace-nowrap">{{ $rangeLabel }}</span>
        @endif
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition.opacity.duration.100ms
        role="dialog"
        aria-label="Filter tanggal"
        class="absolute left-0 top-full z-30 mt-2 w-[19.5rem] max-w-[calc(100vw-2rem)] rounded-sm border border-gray-300 bg-white p-4 shadow-lg"
    >
        <p class="text-sm font-semibold text-gray-900">Filter tanggal</p>

        <div class="mt-3 flex flex-wrap gap-1.5">
            <template x-for="item in presets" :key="item.label">
                <button
                    type="button"
                    @click="preset(item)"
                    :class="from === item.from && to === item.to ? 'border-primary bg-primary text-white' : 'border-gray-300 bg-white text-gray-600 hover:border-gray-400 hover:bg-gray-50'"
                    class="rounded-sm border px-2.5 py-1.5 text-xs font-medium transition"
                    x-text="item.label"
                ></button>
            </template>
        </div>

        {{-- Rentang atau satu hari --}}
        <div class="mt-4 inline-flex rounded-sm border border-gray-300 p-0.5 text-xs font-medium" role="tablist" aria-label="Jenis filter">
            <button type="button" role="tab" :aria-selected="mode === 'range'" @click="mode = 'range'" :class="mode === 'range' ? 'bg-gray-800 text-white' : 'text-gray-600 hover:bg-gray-100'" class="rounded-sm px-3 py-1.5 transition">Rentang tanggal</button>
            <button type="button" role="tab" :aria-selected="mode === 'day'" @click="mode = 'day'" :class="mode === 'day' ? 'bg-gray-800 text-white' : 'text-gray-600 hover:bg-gray-100'" class="rounded-sm px-3 py-1.5 transition">1 tanggal</button>
        </div>

        <div class="mt-3 grid gap-3" :class="mode === 'range' && 'grid-cols-2'">
            <label class="block text-xs font-medium text-gray-600">
                <span x-text="mode === 'day' ? 'Tanggal' : 'Dari'"></span>
                <input type="date" x-model="from" :max="max" class="mt-1 block w-full rounded-sm border border-gray-300 bg-white px-2.5 py-2 text-sm text-gray-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            </label>
            <label class="block text-xs font-medium text-gray-600" x-show="mode === 'range'">
                Sampai
                <input type="date" x-model="to" :max="max" class="mt-1 block w-full rounded-sm border border-gray-300 bg-white px-2.5 py-2 text-sm text-gray-900 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            </label>
        </div>

        <div class="mt-4 flex items-center justify-between gap-2">
            <button type="button" x-show="from || to" @click="clear()" class="text-sm font-medium text-gray-500 hover:text-primary">Hapus filter</button>
            <span x-show="! (from || to)"></span>
            <button type="button" @click="apply()" :disabled="! from && ! to" class="rounded-sm bg-primary px-4 py-2 text-sm font-semibold text-white transition hover:bg-primary-dark disabled:cursor-not-allowed disabled:bg-gray-300">Terapkan</button>
        </div>
    </div>
</div>
