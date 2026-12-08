{{-- Props: title (wajib). Slot = keterangan singkat; slot "meta" (opsional) tampil di samping keterangan. Dipakai di @section('header'). --}}
@props(['title'])

<h1 class="font-display text-2xl font-bold text-gray-900" title="{{ $title }}">{{ $title }}</h1>
@isset($meta)
    <div class="header-meta">
        <p class="mt-0! min-w-0 text-sm text-gray-500">{{ $slot }}</p>
        {{ $meta }}
    </div>
@else
    <p class="mt-1 text-sm text-gray-500">{{ $slot }}</p>
@endisset
