{{-- Props: name (dibuka lewat $dispatch('open-modal', 'nama')), title (opsional). Untuk konfirmasi ya/tidak pakai x-ui.confirm-dialog. --}}
@props(['name', 'title' => null])

<div x-data="{ show: false }" x-show="show" x-cloak
     @open-modal.window="if ($event.detail === '{{ $name }}') show = true"
     @keydown.escape.window="show = false"
     class="fixed inset-0 z-[90] flex items-center justify-center p-4" role="dialog" aria-modal="true">
    <div class="absolute inset-0 bg-black/60" @click="show = false" aria-hidden="true"></div>
    <div {{ $attributes->merge(['class' => 'relative w-full max-w-lg rounded border border-gray-200 bg-white p-6 shadow-xl']) }}>
        <button type="button" @click="show = false" aria-label="Tutup" class="absolute right-3 top-3 rounded p-1 text-gray-400 hover:bg-gray-100">
            <x-ui.icon name="close" class="h-5 w-5" />
        </button>
        @if ($title)
            <h2 class="pr-8 text-base font-semibold text-gray-900">{{ $title }}</h2>
        @endif
        {{ $slot }}
    </div>
</div>
