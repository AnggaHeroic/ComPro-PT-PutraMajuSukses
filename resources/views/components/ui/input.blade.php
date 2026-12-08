{{-- Props: label (opsional; bila diisi, tampil bersama pesan error), wrapperClass (class pembungkus saat ada label). Atribut lain diteruskan ke elemen. --}}
@props(['disabled' => false, 'label' => null, 'wrapperClass' => null])

@if ($label)
    <div @if ($wrapperClass) class="{{ $wrapperClass }}" @endif>
        <x-ui.label :for="$attributes->get('id', $attributes->get('name'))" :value="$label" />
        <input @disabled($disabled) {{ $attributes->merge(['class' => 'block w-full form-control placeholder:text-gray-400 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-500']) }}>
        <x-ui.error :messages="$errors->get($attributes->get('name'))" class="mt-2" />
    </div>
@else
    <input @disabled($disabled) {{ $attributes->merge(['class' => 'block w-full form-control placeholder:text-gray-400 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-500']) }}>
@endif
