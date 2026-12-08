{{-- Props: url, section. --}}
@props(['url', 'section'])

{{-- Pratinjau satu bagian halaman publik (bukan seluruh halaman), memakai isian form yang belum disimpan. --}}
<div
    x-data="sectionPreview({ url: @js($url) })"
    x-effect="active === @js($section) && ! loadedOnce && schedule(0)"
    class="mb-8 overflow-hidden rounded-sm border border-gray-300 bg-white"
>
    <div class="flex flex-col gap-3 border-b border-gray-300 bg-gray-50 px-4 py-3 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                <h3 class="text-sm font-semibold text-gray-900">Pratinjau di website</h3>
                <span x-show="dirty" x-cloak class="inline-flex items-center gap-1 rounded-sm bg-amber-100 px-2 py-0.5 text-[11px] font-medium text-amber-800">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                    Belum disimpan
                </span>
            </div>
            <p class="mt-0.5 text-xs leading-5 text-gray-500">Begini tampilan bagian ini di halaman publik. Pratinjau diperbarui setelah Anda menyimpan.</p>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            <button type="button" @click="schedule(0)" class="inline-flex items-center gap-1.5 rounded border border-gray-300 bg-white px-2.5 py-1 text-xs font-medium text-gray-700 transition hover:bg-gray-100">
                <x-ui.icon name="refresh" class="h-3.5 w-3.5" ::class="loading && 'animate-spin'" />
                Muat ulang
            </button>
            <button type="button" @click="open = ! open" :aria-expanded="open" class="rounded border border-gray-300 bg-white px-2.5 py-1 text-xs font-medium text-gray-700 transition hover:bg-gray-100" x-text="open ? 'Sembunyikan' : 'Tampilkan'"></button>
        </div>
    </div>

    <div
        x-show="open"
        x-ref="box"
        class="relative overflow-hidden bg-slate-100"
        :style="{ height: Math.max(height * scale, 120) + 'px' }"
    >
        <iframe
            x-ref="frame"
            title="Pratinjau bagian"
            tabindex="-1"
            class="pointer-events-none absolute left-0 top-0 w-[1280px] origin-top-left border-0 bg-white"
            :style="{ transform: `scale(${scale})` }"
            @load="measure()"
        ></iframe>

        <div x-show="loading" x-cloak class="absolute inset-0 flex items-center justify-center bg-white/70 text-xs font-medium text-gray-500">Menyiapkan pratinjau…</div>
        <div x-show="error" x-cloak class="absolute inset-0 flex flex-col items-center justify-center gap-2 bg-white text-xs text-gray-600">
            <p>Pratinjau tidak dapat ditampilkan.</p>
            <button type="button" @click="schedule(0)" class="rounded border border-gray-300 px-2.5 py-1 font-medium text-gray-700 hover:bg-gray-50">Coba lagi</button>
        </div>
    </div>

    <p x-show="open" class="border-t border-gray-300 bg-gray-50 px-4 py-2.5 text-[11px] leading-4 text-gray-500">Foto yang baru Anda pilih tampil di website setelah Anda menekan Simpan.</p>
</div>
