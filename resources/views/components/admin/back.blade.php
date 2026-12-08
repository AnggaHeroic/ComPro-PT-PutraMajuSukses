{{-- Props: href, label. --}}
@props(['href', 'label' => 'Kembali'])

<a
    href="{{ $href }}"
    {{ $attributes->merge(['class' => 'group inline-flex items-center gap-2 rounded border border-gray-300 bg-white py-1.5 pl-1.5 pr-3.5 text-[13px] font-semibold text-gray-700 shadow-sm transition hover:border-primary hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 active:translate-y-px']) }}
>
    <span class="flex h-5 w-5 items-center justify-center rounded bg-gray-100 text-gray-600 transition group-hover:bg-primary group-hover:text-white">
        <x-ui.icon name="back" class="h-3 w-3" stroke-width="2.4" />
    </span>
    {{ $label }}
</a>
